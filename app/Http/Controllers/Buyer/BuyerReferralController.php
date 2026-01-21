<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerReferral;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BuyerReferralController extends Controller
{
    /**
     * Display referral page
     */
    public function index(): Response
    {
        $buyer = auth()->user();
        
        $referral = $buyer->buyerReferral;

        return Inertia::render('buyer/referrals/Index', [
            'referral' => $referral,
            'referralCode' => $buyer->referral_code,
        ]);
    }

    /**
     * Get referral statistics
     */
    public function stats(): Response
    {
        $buyer = auth()->user();
        
        $referral = $buyer->buyerReferral;

        $stats = [
            'total_referrals' => $referral->total_referrals ?? 0,
            'successful_referrals' => $referral->successful_referrals ?? 0,
            'total_earnings' => $referral->total_earnings ?? 0,
            'referral_code' => $buyer->referral_code,
            'referral_url' => url('/buyer/register?ref=' . $buyer->referral_code),
        ];

        return response()->json($stats);
    }
}
