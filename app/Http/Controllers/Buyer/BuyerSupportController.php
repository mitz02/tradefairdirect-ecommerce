<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerDispute;
use App\Models\Buyer\BuyerOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BuyerSupportController extends Controller
{
    /**
     * Display support page
     */
    public function index(): Response
    {
        $buyer = auth()->user();

        return Inertia::render('buyer/support/Index', [
            'recentOrders' => $buyer->buyerOrders()
                ->whereIn('status', ['delivered', 'completed'])
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }

    /**
     * Display disputes
     */
    public function disputes(): Response
    {
        $buyer = auth()->user();
        
        $disputes = $buyer->buyerDisputes()
            ->with(['order', 'vendor.user'])
            ->latest()
            ->paginate(15);

        return Inertia::render('buyer/support/Disputes', [
            'disputes' => $disputes,
        ]);
    }

    /**
     * Create a new dispute
     */
    public function createDispute(Request $request)
    {
        $buyer = auth()->user();

        $validated = $request->validate([
            'order_id' => 'required|exists:buyer_orders,id',
            'type' => 'required|in:damaged,missing,wrong_item,quality_issue,other',
            'subject' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'evidence' => 'nullable|array',
            'evidence.*' => 'file|image|max:5120',
        ]);

        // Verify order belongs to buyer
        $order = BuyerOrder::where('id', $validated['order_id'])
            ->where('buyer_id', $buyer->id)
            ->firstOrFail();

        // Handle evidence uploads
        $evidenceUrls = [];
        if ($request->hasFile('evidence')) {
            foreach ($request->file('evidence') as $file) {
                $path = $file->store('buyer_disputes', 'public');
                $evidenceUrls[] = '/storage/' . $path;
            }
        }

        $disputeNumber = 'DSP-' . strtoupper(Str::random(10));

        $created = BuyerDispute::create([
            'buyer_id' => $buyer->id,
            'order_id' => $order->id,
            'vendor_id' => $order->vendor_id,
            'dispute_number' => $disputeNumber,
            'type' => $validated['type'],
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'evidence' => $evidenceUrls,
            'status' => 'open',
        ]);

        // Create notification
        \App\Models\Buyer\BuyerNotification::create([
            'buyer_id' => $buyer->id,
            'type' => 'dispute_created',
            'title' => 'Dispute Created',
            'message' => "Your dispute #{$disputeNumber} has been submitted and is under review.",
            'action_url' => "/buyer/support/disputes/{$created->id}",
        ]);

        return back()->with('success', 'Dispute submitted successfully.');
    }

    /**
     * Display dispute detail
     */
    public function disputeDetail($dispute): Response
    {
        $buyer = auth()->user();
        $buyerDispute = is_numeric($dispute)
            ? BuyerDispute::findOrFail($dispute)
            : BuyerDispute::where('dispute_number', $dispute)->firstOrFail();

        if ($buyerDispute->buyer_id !== $buyer->id) {
            abort(403);
        }

        $buyerDispute->load(['order.items.product', 'vendor.user']);

        return Inertia::render('buyer/support/DisputeDetail', [
            'dispute' => $buyerDispute,
        ]);
    }

    /**
     * Upload additional evidence
     */
    public function uploadEvidence(Request $request, $dispute)
    {
        $buyer = auth()->user();
        $buyerDispute = BuyerDispute::findOrFail($dispute);

        if ($buyerDispute->buyer_id !== $buyer->id) {
            abort(403);
        }

        $validated = $request->validate([
            'evidence' => 'required|array',
            'evidence.*' => 'file|image|max:5120',
        ]);

        $evidenceUrls = $buyerDispute->evidence ?? [];
        
        foreach ($request->file('evidence') as $file) {
            $path = $file->store('buyer_disputes', 'public');
            $evidenceUrls[] = '/storage/' . $path;
        }

        $buyerDispute->update(['evidence' => $evidenceUrls]);

        return back()->with('success', 'Evidence uploaded successfully.');
    }
}
