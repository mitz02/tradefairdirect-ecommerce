<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscription;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    /**
     * Subscribe to newsletter
     */
    public function subscribe(Request $request)
    {
        // Normalize email: trim and lowercase so we don't create duplicates (e.g. Test@Mail.com vs test@mail.com)
        $request->merge([
            'email' => $request->email ? strtolower(trim($request->email)) : '',
        ]);

        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'name' => 'nullable|string|max:255',
        ]);

        $email = $validated['email'];
        $name = $validated['name'] ? trim($validated['name']) : null;

        // Check if email already exists (case-insensitive)
        $existing = NewsletterSubscription::where('email', $email)->first();

        if ($existing) {
            if ($existing->is_active) {
                return back()->with('info', 'You are already subscribed to our newsletter.');
            }

            // Reactivate subscription
            $existing->update([
                'is_active' => true,
                'subscribed_at' => now(),
                'unsubscribed_at' => null,
                'name' => $name ?? $existing->name,
            ]);

            return back()->with('success', 'Welcome back! You have been resubscribed to our newsletter.');
        }

        // Create new subscription
        NewsletterSubscription::create([
            'email' => $email,
            'name' => $name,
            'is_active' => true,
            'subscribed_at' => now(),
        ]);

        return back()->with('success', 'Thank you for subscribing to our newsletter!');
    }
}
