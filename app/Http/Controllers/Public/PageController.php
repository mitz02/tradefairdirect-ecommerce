<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    /**
     * Display the About page
     */
    public function about(): Response
    {
        return Inertia::render('public/pages/About');
    }

    /**
     * Display the Contact page
     */
    public function contact(): Response
    {
        return Inertia::render('public/pages/Contact');
    }

    /**
     * Handle contact form submission
     */
    public function submitContact(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
            'phone' => 'nullable|string|max:20',
        ]);

        // TODO: Send email notification to admin
        // You can implement email sending here using Laravel Mail
        
        return back()->with('success', 'Thank you for contacting us! We will get back to you soon.');
    }
}
