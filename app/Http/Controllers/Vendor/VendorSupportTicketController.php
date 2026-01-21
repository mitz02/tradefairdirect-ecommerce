<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorDisputeTicket;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorSupportTicketController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $disputes = $vendor->disputeTickets()
            ->with(['buyer', 'buyerOrder'])
            ->latest()
            ->limit(10)
            ->get();

        return Inertia::render('vendor/messages/SupportTickets', [
            'disputes' => $disputes,
        ]);
    }
}

