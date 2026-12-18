<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\Review;
use App\Models\ReviewImage;
use App\Models\ReviewInvite;
use App\Models\ThemeSetting;
use App\Rules\SafeMediaFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class ReviewInviteController extends Controller
{
    public function show(string $token)
    {
        $invite = ReviewInvite::where('token', $token)
            ->with(['order.items.product.images', 'order.items.sku'])
            ->first();

        $storeName = ThemeSetting::where('group', 'general')->where('key', 'store_name')->value('value')
            ?? config('app.name', 'Vyora');

        if (! $invite || ! $invite->isUsable()) {
            $reason = ! $invite
                ? 'This review link is invalid.'
                : ($invite->isCompleted()
                    ? 'Thank you! Reviews for this order have already been submitted.'
                    : 'This review link has expired.');

            return view('frontend.review-invite', [
                'storeName' => $storeName,
                'invite' => $invite,
                'usable' => false,
                'statusReason' => $reason,
                'items' => collect(),
            ]);
        }

        $order = $invite->order;
        $reviewedProductIds = Review::where('order_id', $order->id)
            ->pluck('product_id')
            ->all();

        // Deduplicate by product_id and exclude deleted/fully-returned items
        $items = $order->items
            ->filter(fn ($item) => $item->product_id && $item->product && (int) $item->quantity > (int) ($item->returned_quantity ?? 0))
            ->unique('product_id')
            ->map(function ($item) use ($reviewedProductIds) {
                $primary = $item->product->images->where('is_primary', true)->first()
                    ?? $item->product->images->first();

                return [
                    'product_id' => $item->product_id,
                    'name' => $item->product->name,
                    'image_url' => $primary?->url ?? $item->image_url,
                    'already_reviewed' => in_array($item->product_id, $reviewedProductIds, true),
                ];
            })
            ->values();

        if ($items->isEmpty()) {
            return view('frontend.review-invite', [
                'storeName' => $storeName,
                'invite' => $invite,
                'usable' => false,
                'statusReason' => 'No reviewable products were found for this order.',
                'items' => collect(),
            ]);
        }

        return view('frontend.review-invite', [
            'storeName' => $storeName,
            'invite' => $invite,
            'usable' => true,
            'statusReason' => null,
            'items' => $items,
        ]);
    }

    public function store(Request $request, string $token)
    {
        $request->validate([
            'product_id' => 'required|integer',
            'rating' => 'required|numeric|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
            'images' => 'nullable|array|max:5',
            'images.*' => ['nullable', 'mimes:jpeg,png,jpg,gif,webp,heic,heif', 'max:8192', new SafeMediaFile()],
        ]);

        $result = DB::transaction(function () use ($request, $token) {
            $invite = ReviewInvite::where('token', $token)->lockForUpdate()->first();
            if (! $invite) {
                return ['ok' => false, 'status' => 404, 'message' => 'This review link is invalid.'];
            }

            $invite->load(['order.items.product', 'order.user', 'order.shippingAddress']);
            if (! $invite->isUsable()) {
                return ['ok' => false, 'status' => 410, 'message' => 'This review link has expired or has already been used.'];
            }

            $order = $invite->order;
            $productId = (int) $request->input('product_id');

            $orderItem = $order->items->first(function ($item) use ($productId) {
                return (int) $item->product_id === $productId
                    && $item->product !== null
                    && (int) $item->quantity > (int) ($item->returned_quantity ?? 0);
            });
            if (! $orderItem) {
                return ['ok' => false, 'status' => 422, 'message' => 'This product is not eligible for review on this order.'];
            }

            $alreadyReviewed = Review::where('order_id', $order->id)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->exists();

            if ($alreadyReviewed) {
                return ['ok' => false, 'status' => 422, 'message' => 'You have already reviewed this product for this order.'];
            }

            $reviewerName = $order->user?->name
                ?? $order->customer_name
                ?? $order->shippingAddress?->name
                ?? 'Verified Buyer';

            $review = Review::create([
                'product_id' => $productId,
                'user_id' => $order->user_id,
                'reviewer_name' => $reviewerName,
                'order_id' => $order->id,
                'rating' => $request->input('rating'),
                'comment' => $request->input('comment') !== null ? strip_tags((string) $request->input('comment')) : null,
            ]);

            if ($request->hasFile('images')) {
                $destinationPath = public_path('storage/reviews');
                if (! file_exists($destinationPath)) {
                    mkdir($destinationPath, 0755, true);
                }

                foreach ($request->file('images') as $file) {
                    $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                    $fileName = time().'_'.Str::random(5).'_'.Str::slug($originalName).'.webp';

                    try {
                        $image = Image::read($file->getRealPath());
                        $image->scaleDown(1200, 1200);
                        $image->toWebp(80)->save($destinationPath.'/'.$fileName);
                        $savedPath = 'storage/reviews/'.$fileName;
                    } catch (\Throwable $e) {
                        $ext = $file->guessExtension() ?: 'jpg';
                        $fallbackName = time().'_'.Str::random(5).'_'.Str::slug($originalName).'.'.$ext;
                        $file->move($destinationPath, $fallbackName);
                        $savedPath = 'storage/reviews/'.$fallbackName;
                    }

                    ReviewImage::create([
                        'review_id' => $review->id,
                        'image_path' => $savedPath,
                    ]);
                }
            }

            // Lock the invite permanently once every distinct reviewable product in the order has been reviewed
            $distinctProductIds = $order->items
                ->filter(fn ($item) => $item->product_id && $item->product && (int) $item->quantity > (int) ($item->returned_quantity ?? 0))
                ->pluck('product_id')
                ->unique()
                ->values();
            $reviewedCount = Review::where('order_id', $order->id)
                ->whereIn('product_id', $distinctProductIds)
                ->distinct('product_id')
                ->count('product_id');

            if ($reviewedCount >= $distinctProductIds->count()) {
                $invite->update(['completed_at' => now()]);
            }

            AdminNotification::notify(
                'new_review',
                "New {$review->rating}★ Review on {$orderItem->product->name}",
                "{$reviewerName} submitted a verified review via WhatsApp.",
                route('admin.reviews.index'),
                'review',
                $review->id
            );

            return ['ok' => true, 'completed' => $invite->fresh()->isCompleted()];
        });

        if (! $result['ok']) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $result['message']], $result['status']);
            }

            return redirect()->route('frontend.review-invite.show', $token)->with('error', $result['message']);
        }

        $msg = $result['completed']
            ? 'Thank you! Your review has been submitted.'
            : 'Review submitted! You can review the remaining item(s) below.';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $msg, 'completed' => $result['completed']]);
        }

        return redirect()->route('frontend.review-invite.show', $token)->with('success', $msg);
    }
}
