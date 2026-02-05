<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Receipt - {{ $order->order_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 12px; color: #333; line-height: 1.6; padding: 20px; }
        .receipt { max-width: 800px; margin: 0 auto; background: #fff; }
        .receipt-header { text-align: center; margin-bottom: 30px; }
        .receipt-logo { max-height: 50px; max-width: 180px; margin-bottom: 12px; }
        .receipt-header h1 { font-size: 24px; font-weight: bold; color: #000; }
        .store-info { margin-bottom: 20px; }
        .store-name { font-size: 16px; font-weight: bold; color: #000; }
        .store-address { font-size: 11px; color: #666; }
        hr { border: none; border-top: 1px solid #ddd; margin: 20px 0; }
        .info-section { display: flex; justify-content: space-between; margin-bottom: 25px; }
        .customer-info { flex: 1; }
        .customer-info h3 { font-size: 13px; font-weight: bold; margin-bottom: 8px; color: #000; }
        .customer-info p { font-size: 11px; margin: 2px 0; color: #333; }
        .receipt-details { background: #f5f5f5; padding: 12px; border-radius: 4px; min-width: 220px; }
        .receipt-number { font-size: 14px; font-weight: bold; margin-bottom: 8px; color: #000; }
        .detail-row { display: flex; justify-content: space-between; margin: 4px 0; font-size: 11px; }
        .detail-label { color: #555; }
        .detail-value { font-weight: bold; color: #000; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        thead { background: #F68B1E; color: #fff; }
        th { padding: 10px 8px; text-align: left; font-weight: bold; font-size: 11px; }
        th:last-child, td:last-child { text-align: right; }
        td { padding: 10px 8px; border-bottom: 1px solid #eee; font-size: 11px; }
        .product-name { font-weight: bold; }
        .product-sku { font-size: 10px; color: #666; }
        .summary { margin-top: 15px; padding: 12px; background: #f5f5f5; border-radius: 4px; }
        .summary-row { display: flex; justify-content: space-between; margin: 6px 0; font-size: 11px; }
        .summary-total { font-size: 14px; font-weight: bold; margin-top: 10px; padding-top: 10px; border-top: 1px solid #ddd; }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="receipt-header">
            @if(!empty($logoBase64))
            <img src="data:image/png;base64,{{ $logoBase64 }}" alt="Logo" class="receipt-logo" />
            @endif
            <h1>ORDER RECEIPT</h1>
        </div>
        
        <div class="store-info">
            <div class="store-name">{{ $order->vendor->store_name ?? 'Store' }}</div>
            <div class="store-address">
                @if($order->vendor->kyc_business_address ?? null)
                    {{ $order->vendor->kyc_business_address }}
                @else
                    {{ $order->vendor->user->address ?? 'Address not provided' }}
                @endif
            </div>
        </div>
        
        <hr>
        
        <div class="info-section">
            <div class="customer-info">
                <h3>Customer</h3>
                <p><strong>Name:</strong> {{ $order->getCustomerName() ?? 'N/A' }}</p>
                <p><strong>Address:</strong> {{ $order->shipping_address['address_line_1'] ?? 'N/A' }}</p>
                @if(!empty($order->shipping_address['address_line_2']))
                    <p>{{ $order->shipping_address['address_line_2'] }}</p>
                @endif
                <p>{{ $order->shipping_address['city'] ?? '' }}, {{ $order->shipping_address['state'] ?? '' }}{{ !empty($order->shipping_address['postal_code']) ? ' ' . $order->shipping_address['postal_code'] : '' }}</p>
                <p><strong>Phone:</strong> {{ $order->shipping_address['phone'] ?? $order->getCustomerPhone() ?? 'N/A' }}</p>
                <p><strong>Email:</strong> {{ $order->shipping_address['email'] ?? $order->getCustomerEmail() ?? 'N/A' }}</p>
            </div>
            
            <div class="receipt-details">
                <div class="receipt-number">Receipt #{{ $order->order_number }}</div>
                <div class="detail-row">
                    <span class="detail-label">Date:</span>
                    <span class="detail-value">{{ \Carbon\Carbon::parse($order->created_at)->format('d/m/Y H:i') }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Total:</span>
                    <span class="detail-value">₦{{ number_format($order->total, 2) }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Payment:</span>
                    <span class="detail-value">
                        @if($order->payment_method === 'stripe' || $order->payment_method === 'flutterwave')
                            Card
                        @elseif($order->payment_method === 'wallet')
                            Wallet
                        @else
                            {{ ucfirst($order->payment_method ?? 'N/A') }}
                        @endif
                    </span>
                </div>
            </div>
        </div>
        
        <hr>
        
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                <tr>
                    <td>
                        <div class="product-name">{{ $item->product_name }}</div>
                        <div class="product-sku">{{ $item->product_sku }}</div>
                    </td>
                    <td>{{ $item->quantity }}</td>
                    <td style="text-align:right">₦{{ number_format($item->unit_price, 2) }}</td>
                    <td style="text-align:right">₦{{ number_format($item->total_price, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        
        <div class="summary">
            @if(($order->subtotal ?? 0) > 0)
            <div class="summary-row">
                <span>Subtotal:</span>
                <span>₦{{ number_format($order->subtotal, 2) }}</span>
            </div>
            @endif
            @if(($order->shipping_cost ?? 0) > 0)
            <div class="summary-row">
                <span>Shipping:</span>
                <span>₦{{ number_format($order->shipping_cost, 2) }}</span>
            </div>
            @endif
            @if(($order->tax ?? 0) > 0)
            <div class="summary-row">
                <span>Tax:</span>
                <span>₦{{ number_format($order->tax, 2) }}</span>
            </div>
            @endif
            @if(($order->coupon_discount ?? 0) > 0)
            <div class="summary-row">
                <span>Discount:</span>
                <span>- ₦{{ number_format($order->coupon_discount, 2) }}</span>
            </div>
            @endif
            <div class="summary-row summary-total">
                <span>Total:</span>
                <span>₦{{ number_format($order->total, 2) }}</span>
            </div>
        </div>
    </div>
</body>
</html>
