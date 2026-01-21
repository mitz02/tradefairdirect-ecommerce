<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorMessage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorMessageController extends Controller
{
    public function buyerMessages(): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        // Get all unique buyers who have messaged this vendor (using BuyerMessage model)
        $buyerConversations = \App\Models\Buyer\BuyerMessage::where('vendor_id', $vendor->id)
            ->with('buyer')
            ->select('buyer_id')
            ->distinct()
            ->get()
            ->map(function ($message) use ($vendor) {
                $buyer = \App\Models\User::find($message->buyer_id);
                $lastMessage = \App\Models\Buyer\BuyerMessage::where('vendor_id', $vendor->id)
                    ->where('buyer_id', $message->buyer_id)
                    ->latest()
                    ->first();
                
                $unreadCount = \App\Models\Buyer\BuyerMessage::where('vendor_id', $vendor->id)
                    ->where('buyer_id', $message->buyer_id)
                    ->where('sender_type', 'buyer')
                    ->where('is_read', false)
                    ->count();
                
                return [
                    'buyer' => $buyer,
                    'lastMessage' => $lastMessage,
                    'unreadCount' => $unreadCount,
                ];
            })
            ->sortByDesc(function ($conversation) {
                return $conversation['lastMessage']->created_at ?? now();
            })
            ->values();

        return Inertia::render('vendor/messages/BuyerMessages', [
            'conversations' => $buyerConversations,
        ]);
    }

    /**
     * Get conversation with a specific buyer
     */
    public function buyerConversation($buyerId): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        $buyer = \App\Models\User::findOrFail($buyerId);

        $messages = \App\Models\Buyer\BuyerMessage::where('vendor_id', $vendor->id)
            ->where('buyer_id', $buyer->id)
            ->with(['buyer', 'vendor.user', 'order'])
            ->latest()
            ->get();

        // Mark buyer messages as read
        \App\Models\Buyer\BuyerMessage::where('vendor_id', $vendor->id)
            ->where('buyer_id', $buyer->id)
            ->where('sender_type', 'buyer')
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return Inertia::render('vendor/messages/BuyerChat', [
            'buyer' => $buyer,
            'messages' => $messages,
        ]);
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $validated = $request->validate([
            'buyer_id' => 'required|exists:users,id',
            'order_id' => 'nullable|exists:buyer_orders,id',
            'message' => 'required|string|max:5000',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|image|max:5120',
        ]);

        $buyer = \App\Models\User::findOrFail($validated['buyer_id']);
        $order = isset($validated['order_id']) 
            ? \App\Models\Buyer\BuyerOrder::find($validated['order_id'])
            : null;

        // Handle file uploads
        $attachmentUrls = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('buyer_messages', 'public');
                $attachmentUrls[] = '/storage/' . $path;
            }
        }

        // Create message using BuyerMessage model
        \App\Models\Buyer\BuyerMessage::create([
            'buyer_id' => $buyer->id,
            'order_id' => $order?->id,
            'vendor_id' => $vendor->id,
            'sender_type' => 'vendor',
            'message' => $validated['message'],
            'attachments' => $attachmentUrls,
            'is_read' => false,
        ]);

        // Create notification for buyer
        \App\Models\Buyer\BuyerNotification::create([
            'buyer_id' => $buyer->id,
            'type' => 'new_message',
            'title' => 'New Message from Vendor',
            'message' => $vendor->store_name . ' sent you a message',
            'action_url' => $order 
                ? '/buyer/messages/order/' . $order->id 
                : '/buyer/messages/vendor/' . $vendor->id,
            'is_read' => false,
        ]);

        return back()->with('success', 'Message sent successfully.');
    }

    public function markAsRead(VendorMessage $vendorMessage)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $vendorMessage->vendor_id !== $vendor->user_id) {
            abort(403);
        }

        $vendorMessage->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return back()->with('success', 'Message marked as read.');
    }
}

