<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LogisticsReferralController extends Controller
{
    /**
     * Display referral page
     */
    public function index(): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $referral = $logisticsUser->referral()->first();

        return Inertia::render('logistics/referrals/Index', [
            'referral' => $referral,
        ]);
    }

    /**
     * Get referral statistics
     */
    public function stats(): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $referral = $logisticsUser->referral()->first();

        $stats = [
            'total_referrals' => $referral->total_referrals ?? 0,
            'successful_referrals' => $referral->successful_referrals ?? 0,
            'pending_referrals' => $referral->pending_referrals ?? 0,
            'total_earnings' => $referral->total_earnings ?? 0,
            'pending_earnings' => $referral->pending_earnings ?? 0,
            'referral_code' => $referral->referral_code ?? 'N/A',
            'referral_link' => $referral->referral_link ?? url('/logistics/register'),
        ];

        return response()->json($stats);
    }
}
