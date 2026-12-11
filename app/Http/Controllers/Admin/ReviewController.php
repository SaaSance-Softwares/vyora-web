<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $query = Review::with(['product', 'user', 'images']);

        if ($status = $request->input('status')) {
            if ($status === 'approved') {
                $query->where('is_approved', true);
            } elseif ($status === 'pending') {
                $query->where('is_approved', false);
            }
        }

        if ($rating = $request->input('rating')) {
            $query->where('rating', (int) $rating);
        }

        if ($request->input('has_images') === '1') {
            $query->has('images');
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('comment', 'like', "%{$search}%")
                    ->orWhere('admin_reply', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $reviews = $query->latest()->paginate(20)->withQueryString();

        $totalReviews = Review::count();
        $approvedCount = Review::where('is_approved', true)->count();
        $pendingCount = Review::where('is_approved', false)->count();

        $stats = [
            'all' => $totalReviews,
            'approved' => $approvedCount,
            'pending' => $pendingCount,
        ];

        $kpis = [
            'total_reviews' => $totalReviews,
            'avg_rating' => $totalReviews > 0 ? round((float) Review::avg('rating'), 1) : 0.0,
            'pending_approval' => $pendingCount,
            'with_photos' => Review::has('images')->count(),
        ];

        return view('admin.reviews.index', compact('reviews', 'stats', 'kpis'));
    }

    public function reply(Request $request, Review $review)
    {
        $request->strictValidate([
            'admin_reply' => 'nullable|string|max:5000',
        ]);

        $review->update([
            'admin_reply' => $request->admin_reply,
        ]);

        return back()->with('success', 'Reply updated successfully.');
    }

    public function destroyImage($id)
    {
        $image = \App\Models\ReviewImage::findOrFail($id);
        $path = public_path($image->image_path);
        if (file_exists($path)) {
            @unlink($path);
        }
        $image->delete();
        return back()->with('success', 'Image deleted successfully.');
    }

    public function destroy(Review $review)
    {
        // Delete images from storage first
        foreach ($review->images as $image) {
            $path = public_path($image->image_path);
            if (file_exists($path)) {
                @unlink($path);
            }
        }

        $review->delete();

        return back()->with('success', 'Review deleted successfully.');
    }

    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|in:approve,reject,delete',
            'selected_ids' => 'required|array',
            'selected_ids.*' => 'exists:reviews,id',
        ]);

        $action = $request->action;
        $ids = $request->selected_ids;

        if ($action === 'approve') {
            Review::whereIn('id', $ids)->update(['is_approved' => true]);
            return back()->with('success', 'Selected reviews have been approved.');
        } elseif ($action === 'reject') {
            Review::whereIn('id', $ids)->update(['is_approved' => false]);
            return back()->with('success', 'Selected reviews have been rejected.');
        } elseif ($action === 'delete') {
            $reviews = Review::whereIn('id', $ids)->get();
            foreach ($reviews as $review) {
                foreach ($review->images as $image) {
                    $path = public_path($image->image_path);
                    if (file_exists($path)) {
                        @unlink($path);
                    }
                }
                $review->delete();
            }
            return back()->with('success', 'Selected reviews have been deleted.');
        }

        return back()->with('error', 'Invalid action.');
    }
}
