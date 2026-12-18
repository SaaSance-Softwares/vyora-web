<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function subscribe(Request $request)
    {
        $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $email = strtolower(trim((string) $request->email));

        if (NewsletterSubscriber::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return response()->json([
                'message' => 'The email has already been taken.',
                'errors' => ['email' => ['This email is already subscribed to the newsletter.']],
            ], 422);
        }

        NewsletterSubscriber::create([
            'email' => $email,
            'ip_address' => $request->ip(),
            'status' => 'subscribed',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Successfully subscribed to the newsletter.',
        ]);
    }
}
