<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerMessage;
use App\Models\Buyer\BuyerOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class BuyerMessageController extends Controller
{
    /**
     * Display a listing of buyer messages
     */
    public function index(): Response
    {
        $buyer = auth()->user();
        
        // Get unique orders with messages
        $ordersWithMessages = $buyer->buyerOrders()
            ->whereHas('messages')
            ->with(['vendor.user', 'messages' => function($query) {
                $query->latest()->limit(1);
            }])
            ->latest()
            ->get();

        // Get unique vendor conversations (not order-based)
        $vendorConversations = BuyerMessage::where('buyer_id', $buyer->id)
            ->whereNotNull('vendor_id')
            ->whereNull('order_id')
            ->with(['vendor.user'])
            ->select('vendor_id')
            ->distinct()
            ->get()
            ->map(function ($message) use ($buyer) {
                $vendor = \App\Models\Vendor::with('user')->find($message->vendor_id);
                $lastMessage = BuyerMessage::where('buyer_id', $buyer->id)
                    ->where('vendor_id', $message->vendor_id)
                    ->whereNull('order_id')
                    ->latest()
                    ->first();
                
                return [
                    'vendor' => $vendor,
                    'lastMessage' => $lastMessage,
                ];
            });

        // Get unique logistics conversations
        $logisticsConversations = BuyerMessage::where('buyer_id', $buyer->id)
            ->whereNotNull('logistics_provider_id')
            ->with(['logisticsProvider.logisticsUser'])
            ->select('logistics_provider_id')
            ->distinct()
            ->get()
            ->map(function ($message) use ($buyer) {
                $logistics = \App\Models\User::with('logisticsUser')->find($message->logistics_provider_id);
                $lastMessage = BuyerMessage::where('buyer_id', $buyer->id)
                    ->where('logistics_provider_id', $message->logistics_provider_id)
                    ->latest()
                    ->first();
                
                return [
                    'logistics' => $logistics,
                    'lastMessage' => $lastMessage,
                ];
            });

        return Inertia::render('buyer/messages/Index', [
            'ordersWithMessages' => $ordersWithMessages,
            'vendorConversations' => $vendorConversations,
            'logisticsConversations' => $logisticsConversations,
        ]);
    }

    /**
     * Get messages for a specific order
     */
    public function orderMessages($orderId): Response
    {
        $buyer = auth()->user();
        
        $order = BuyerOrder::where('id', $orderId)
            ->where('buyer_id', $buyer->id)
            ->with(['vendor.user', 'logisticsProvider'])
            ->firstOrFail();

        $messages = $order->messages()
            ->with(['buyer', 'vendor.user', 'logisticsProvider'])
            ->latest()
            ->get();

        // Mark messages as read
        $order->messages()
            ->where('sender_type', '!=', 'buyer')
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return Inertia::render('buyer/messages/OrderMessages', [
            'order' => $order,
            'messages' => $messages,
        ]);
    }

    /**
     * Store a new message
     */
    public function store(Request $request)
    {
        $buyer = auth()->user();

        $validated = $request->validate([
            'order_id' => 'nullable|exists:buyer_orders,id',
            'vendor_id' => 'nullable|exists:vendors,id',
            'logistics_provider_id' => 'nullable|exists:users,id',
            'message' => 'required|string|max:5000',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|image|max:5120', // 5MB max
        ]);

        $order = null;
        $vendor = null;
        $logisticsProvider = null;

        // If order_id is provided, verify it belongs to buyer
        if (isset($validated['order_id'])) {
            $order = BuyerOrder::where('id', $validated['order_id'])
                ->where('buyer_id', $buyer->id)
                ->firstOrFail();
            $vendor = $order->vendor;
            $logisticsProvider = $order->logisticsProvider;
        } elseif (isset($validated['vendor_id'])) {
            // General vendor conversation
            $vendor = \App\Models\Vendor::findOrFail($validated['vendor_id']);
        } elseif (isset($validated['logistics_provider_id'])) {
            // Logistics conversation
            $logisticsProvider = \App\Models\User::where('id', $validated['logistics_provider_id'])
                ->where('role', 'logistics')
                ->firstOrFail();
        } else {
            return back()->withErrors(['message' => 'Either order_id, vendor_id, or logistics_provider_id is required.']);
        }

        // Handle file uploads
        $attachmentUrls = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('buyer_messages', 'public');
                $attachmentUrls[] = '/storage/' . $path;
            }
        }

        $message = BuyerMessage::create([
            'buyer_id' => $buyer->id,
            'order_id' => $order?->id,
            'vendor_id' => $vendor?->id,
            'logistics_provider_id' => $logisticsProvider?->id ?? $order?->logistics_provider_id,
            'sender_type' => 'buyer',
            'message' => $validated['message'],
            'attachments' => $attachmentUrls,
            'is_read' => false,
        ]);

        // Generate WhatsApp fallback URL if vendor has phone
        if ($vendor->user->phone ?? null) {
            $whatsappNumber = $vendor->user->phone;
            $whatsappMessage = $order 
                ? urlencode("Hello, I have a question about order #{$order->order_number}")
                : urlencode("Hello, I have a question about your products");
            $message->update([
                'whatsapp_fallback_url' => "https://wa.me/{$whatsappNumber}?text={$whatsappMessage}",
            ]);
        }

        // Create notification for vendor (if vendor exists)
        if ($vendor) {
            // Check if this is the first message in this session (first message from this buyer to this vendor)
            // A session is considered new if there are no previous messages from this buyer to this vendor
            $previousMessagesCount = \App\Models\Buyer\BuyerMessage::where('buyer_id', $buyer->id)
                ->where('vendor_id', $vendor->id)
                ->where('sender_type', 'buyer')
                ->where('id', '!=', $message->id) // Exclude the current message
                ->count();
            
            $isFirstMessageInSession = $previousMessagesCount === 0;

            // Check if vendor is online by checking for active session (last activity within last 5 minutes)
            $vendorIsOnline = DB::table('sessions')
                ->where('user_id', $vendor->user_id)
                ->where('last_activity', '>=', now()->subMinutes(5)->timestamp)
                ->exists();

            // Create notification
            // Note: vendor_id in vendor_notifications references users.id, not vendors.id
            $notification = \App\Models\VendorNotification::create([
                'vendor_id' => $vendor->user_id,
                'type' => 'new_message',
                'title' => 'New Message from Buyer',
                'message' => $buyer->name . ' sent you a message: ' . substr($validated['message'], 0, 100) . (strlen($validated['message']) > 100 ? '...' : ''),
                'data' => [
                    'buyer_id' => $buyer->id,
                    'buyer_name' => $buyer->name,
                    'message_id' => $message->id,
                    'is_first_message' => $isFirstMessageInSession,
                    'action_url' => '/vendor/messages/buyer/' . $buyer->id,
                ],
                'is_read' => false,
            ]);

            // Send email notification if vendor is not online (only for first message in session)
            if ($isFirstMessageInSession && !$vendorIsOnline && $vendor->user->email) {
                try {
                    Mail::send('emails.vendor.new-message', [
                        'buyer' => $buyer,
                        'vendor' => $vendor,
                        'message' => $validated['message'],
                        'messageUrl' => url('/vendor/messages/buyer/' . $buyer->id),
                    ], function ($mail) use ($vendor) {
                        $mail->to($vendor->user->email)
                            ->subject('New Message from Buyer - ' . config('app.name'));
                    });
                    Log::info('Email notification sent to vendor', [
                        'vendor_id' => $vendor->id,
                        'vendor_email' => $vendor->user->email,
                        'buyer_id' => $buyer->id,
                        'message_id' => $message->id,
                    ]);
                } catch (\Exception $e) {
                    Log::error('Failed to send email notification to vendor: ' . $e->getMessage(), [
                        'vendor_id' => $vendor->id,
                        'vendor_email' => $vendor->user->email,
                        'buyer_id' => $buyer->id,
                        'message_id' => $message->id,
                        'exception' => $e->getTraceAsString(),
                    ]);
                }
            }
        }

        // Note: Logistics notifications can be handled separately if needed
        // For now, we'll just create the message

        return back()->with('success', 'Message sent successfully.');
    }

    /**
     * Get or create conversation with a vendor
     */
    public function vendorConversation($vendorId): Response
    {
        $buyer = auth()->user();
        $vendor = \App\Models\Vendor::with('user')->findOrFail($vendorId);

        $messages = BuyerMessage::where('buyer_id', $buyer->id)
            ->where('vendor_id', $vendor->id)
            ->whereNull('order_id')
            ->with(['buyer', 'vendor.user'])
            ->latest()
            ->get();

        // Mark vendor messages as read
        BuyerMessage::where('buyer_id', $buyer->id)
            ->where('vendor_id', $vendor->id)
            ->whereNull('order_id')
            ->where('sender_type', 'vendor')
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return Inertia::render('buyer/messages/VendorChat', [
            'vendor' => $vendor,
            'messages' => $messages,
        ]);
    }

    /**
     * Start a new conversation with a vendor
     */
    public function startConversation(Request $request)
    {
        $buyer = auth()->user();

        $validated = $request->validate([
            'vendor_id' => 'required|exists:vendors,id',
            'product_id' => 'nullable|exists:vendor_products,id',
        ]);

        $vendor = \App\Models\Vendor::findOrFail($validated['vendor_id']);

        // Redirect to conversation page
        return redirect()->route('buyer.messages.vendor', $vendor->id)
            ->with('info', 'You can now start chatting with ' . $vendor->store_name);
    }

    /**
     * Get or create conversation with a logistics provider
     */
    public function logisticsConversation($logisticsId): Response
    {
        $buyer = auth()->user();
        $logistics = \App\Models\User::with('logisticsUser')->where('id', $logisticsId)
            ->where('role', 'logistics')
            ->firstOrFail();

        $messages = BuyerMessage::where('buyer_id', $buyer->id)
            ->where('logistics_provider_id', $logistics->id)
            ->with(['buyer', 'logisticsProvider.logisticsUser'])
            ->latest()
            ->get();

        // Mark logistics messages as read
        BuyerMessage::where('buyer_id', $buyer->id)
            ->where('logistics_provider_id', $logistics->id)
            ->where('sender_type', 'logistics')
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return Inertia::render('buyer/messages/LogisticsChat', [
            'logistics' => $logistics,
            'messages' => $messages,
        ]);
    }

    /**
     * Mark message as read
     */
    public function markAsRead($message)
    {
        $buyer = auth()->user();
        $buyerMessage = BuyerMessage::findOrFail($message);

        if ($buyerMessage->buyer_id !== $buyer->id) {
            abort(403);
        }

        $buyerMessage->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return response()->json(['success' => true]);
    }
}
