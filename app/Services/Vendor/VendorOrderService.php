<?php

namespace App\Services\Vendor;

use App\Models\Vendor;
use App\Models\VendorOrder;
use App\Models\VendorProduct;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class VendorOrderService
{
    /**
     * Create a new order
     */
    public function createOrder(Vendor $vendor, VendorProduct $product, User $customer, array $data): VendorOrder
    {
        return DB::transaction(function () use ($vendor, $product, $customer, $data) {
            // Calculate commission
            $commission = $this->calculateCommission($vendor, $data['total_price']);

            // Create order
            $order = VendorOrder::create([
                'order_number' => $this->generateOrderNumber(),
                'vendor_id' => $vendor->id,
                'customer_id' => $customer->id,
                'product_id' => $product->id,
                'variation_id' => $data['variation_id'] ?? null,
                'quantity' => $data['quantity'] ?? 1,
                'unit_price' => $product->price,
                'total_price' => $data['total_price'],
                'commission_amount' => $commission,
                'vendor_earnings' => $data['total_price'] - $commission,
                'shipping_address' => $data['shipping_address'] ?? [],
                'billing_address' => $data['billing_address'] ?? [],
                'shipping_method' => $data['shipping_method'] ?? null,
                'shipping_cost' => $data['shipping_cost'] ?? 0,
                'order_status' => 'pending',
                'payment_status' => 'pending',
                'fulfillment_status' => 'unfulfilled',
                'order_notes' => [
                    ['note' => 'Order placed', 'user' => 'system', 'date' => now()]
                ],
            ]);

            // Update product sales count
            $product->increment('sales_count', $data['quantity']);

            // Update vendor balance
            $vendor->increment('balance', $order->vendor_earnings);

            return $order;
        });
    }

    /**
     * Mark order as paid
     */
    public function markOrderPaid(VendorOrder $order): void
    {
        DB::transaction(function () use ($order) {
            $order->update([
                'payment_status' => 'paid',
                'order_status' => 'processing',
                'confirmed_at' => now(),
                'processing_at' => now(),
            ]);

            // Record analytics
            $this->recordOrderAnalytics($order);
        });
    }

    /**
     * Calculate commission based on vendor settings
     */
    protected function calculateCommission(Vendor $vendor, float $amount): float
    {
        if ($vendor->commission_type === 'percentage') {
            return ($amount * $vendor->commission_rate) / 100;
        } elseif ($vendor->commission_type === 'fixed') {
            return $vendor->commission_rate;
        }

        return 0;
    }

    /**
     * Generate unique order number
     */
    protected function generateOrderNumber(): string
    {
        $prefix = date('Y');
        $number = str_pad(VendorOrder::count() + 1, 6, '0', STR_PAD_LEFT);

        return "{$prefix}-{$number}";
    }

    /**
     * Record order analytics
     */
    protected function recordOrderAnalytics(VendorOrder $order): void
    {
        $vendor = $order->vendor;

        $analytics = \App\Models\VendorAnalytics::firstOrCreate(
            ['vendor_id' => $vendor->id, 'date' => today()],
            ['purchases' => 0, 'revenue' => 0]
        );

        $analytics->update([
            'purchases' => $analytics->purchases + 1,
            'revenue' => $analytics->revenue + $order->vendor_earnings,
        ]);

        // Update vendor stats
        $vendor->update([
            'total_sales' => $vendor->total_sales + 1,
            'total_revenue' => $vendor->total_revenue + $order->total_price,
        ]);
    }

    /**
     * Cancel order and refund if applicable
     */
    public function cancelOrder(VendorOrder $order, string $reason = null): void
    {
        DB::transaction(function () use ($order, $reason) {
            $order->update([
                'order_status' => 'cancelled',
                'cancelled_at' => now(),
                'order_notes' => array_merge($order->order_notes ?? [], [
                    ['note' => $reason ?? 'Order cancelled', 'user' => 'system', 'date' => now()]
                ]),
            ]);

            // Refund vendor balance if order was paid
            if ($order->payment_status === 'paid') {
                $order->vendor->decrement('balance', $order->vendor_earnings);
            }

            // Restore product sales count
            $order->product->decrement('sales_count', $order->quantity);
        });
    }

    /**
     * Get order by number
     */
    public function getOrderByNumber(string $orderNumber): ?VendorOrder
    {
        return VendorOrder::where('order_number', $orderNumber)->first();
    }

    /**
     * Export orders to CSV
     */
    public function exportOrdersToCSV(Vendor $vendor, $startDate = null, $endDate = null)
    {
        $query = $vendor->orders();

        if ($startDate) {
            $query->where('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->where('created_at', '<=', $endDate);
        }

        $orders = $query->with('customer', 'product')->get();

        // CSV generation logic would go here
        return $orders;
    }
}
