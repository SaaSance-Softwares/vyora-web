<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class PageUploadController extends Controller
{
    public function upload(Request $request)
    {
        $request->strictValidate([
            'image' => ['required', 'file', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048', new \App\Rules\SafeMediaFile()], // Max 2MB
        ]);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time().'_'.Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)).'.webp';

            // Store in public/uploads
            $backendPath = public_path('uploads');

            // Create directories if not exists
            if (! file_exists($backendPath)) {
                mkdir($backendPath, 0755, true);
            }

            try {
                // Move to backend
                $file->move($backendPath, $filename);

                // Convert to WebP and downscale oversized banners/images
                try {
                    $img = Image::read($backendPath.'/'.$filename)->scaleDown(width: 1600);
                    $img->toWebp(80)->save($backendPath.'/'.$filename);
                } catch (\Exception $e) {
                    \Log::warning('WebP conversion failed for CMS upload: '.$e->getMessage());
                }

            } catch (\Exception $e) {
                \Log::error('CMS Upload failed: '.$e->getMessage());

                return response()->json(['error' => 'Upload failed: '.$e->getMessage()], 500);
            }

            return response()->json([
                'url' => '/uploads/'.$filename,
                'success' => true,
            ]);
        }

        return response()->json(['error' => 'No file uploaded'], 400);
    }
}
