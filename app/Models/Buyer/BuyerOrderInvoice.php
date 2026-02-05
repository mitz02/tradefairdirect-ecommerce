<?php

namespace App\Models\Buyer;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyerOrderInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'invoice_number',
        'invoice_date',
    ];

    protected $casts = [
        'invoice_date' => 'date',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(BuyerOrder::class, 'order_id');
    }

    /**
     * Generate unique invoice number based on vendor prefix
     * Format: CSC/00014/ (matching reference image format)
     */
    public static function generateInvoiceNumber(BuyerOrder $order): string
    {
        $vendor = $order->vendor;
        
        // Extract first 3 letters from store name (or use first letter of each word)
        $storeName = $vendor->store_name;
        $words = explode(' ', $storeName);
        $prefix = '';
        
        if (count($words) >= 3) {
            // Use first letter of first 3 words
            foreach (array_slice($words, 0, 3) as $word) {
                $prefix .= strtoupper(substr(trim($word), 0, 1));
            }
        } else {
            // Extract first 3 letters from store name
            $storeName = preg_replace('/[^A-Za-z]/', '', $storeName);
            $prefix = strtoupper(substr($storeName, 0, 3));
        }
        
        if (strlen($prefix) < 3) {
            $prefix = str_pad($prefix, 3, 'X', STR_PAD_RIGHT);
        }
        
        // Find last invoice for this vendor (any format)
        $lastInvoice = static::whereHas('order', function($q) use ($vendor) {
            $q->where('vendor_id', $vendor->id);
        })
        ->orderBy('id', 'desc')
        ->first();

        if ($lastInvoice) {
            // Extract number from last invoice (format: PREFIX/NUMBER/)
            $parts = explode('/', $lastInvoice->invoice_number);
            if (count($parts) >= 2) {
                $lastNumber = (int) $parts[1];
                $newNumber = str_pad($lastNumber + 1, 5, '0', STR_PAD_LEFT);
            } else {
                $newNumber = '00001';
            }
        } else {
            $newNumber = '00001';
        }

        return $prefix . '/' . $newNumber . '/';
    }
}
