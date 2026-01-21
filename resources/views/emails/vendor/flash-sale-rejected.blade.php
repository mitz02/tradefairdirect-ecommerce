<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flash Sale Rejected</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
        <h1 style="color: white; margin: 0; font-size: 24px;">⚠️ Flash Sale Rejected</h1>
    </div>
    
    <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; border: 1px solid #e0e0e0;">
        <p style="font-size: 16px; margin-bottom: 20px;">Hello {{ $vendor->store_name ?? 'Vendor' }},</p>
        
        <p style="font-size: 16px; margin-bottom: 20px;">
            We regret to inform you that your flash sale request has been <strong style="color: #ef4444;">rejected</strong> by our admin team.
        </p>
        
        <div style="background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #ef4444;">
            <h2 style="color: #ef4444; margin-top: 0; font-size: 20px;">Flash Sale Details</h2>
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="padding: 8px 0; color: #666;"><strong>Product:</strong></td>
                    <td style="padding: 8px 0; color: #333;">{{ $product->name }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 0; color: #666;"><strong>Original Price:</strong></td>
                    <td style="padding: 8px 0; color: #333;">₦{{ number_format($flashSale->original_price, 2) }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 0; color: #666;"><strong>Flash Sale Price:</strong></td>
                    <td style="padding: 8px 0; color: #333;">₦{{ number_format($flashSale->flash_sale_price, 2) }}</td>
                </tr>
            </table>
        </div>
        
        <div style="background: #fee2e2; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #ef4444;">
            <h3 style="color: #ef4444; margin-top: 0; font-size: 18px;">Rejection Reason</h3>
            <p style="color: #7f1d1d; margin: 0; font-size: 16px;">{{ $rejectionReason }}</p>
        </div>
        
        <p style="font-size: 16px; margin-bottom: 20px;">
            Please review the rejection reason above and make the necessary corrections. You can submit a new flash sale request once you've addressed the issues.
        </p>
        
        <div style="text-align: center; margin: 30px 0;">
            <a href="{{ $flashSaleUrl }}" style="display: inline-block; background: #F68B1E; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 16px;">
                View Flash Sale Details
            </a>
        </div>
        
        <p style="font-size: 14px; color: #666; margin-top: 30px; padding-top: 20px; border-top: 1px solid #e0e0e0;">
            If you have any questions about this rejection, please contact our support team.
        </p>
        
        <p style="font-size: 14px; color: #666; margin-top: 10px;">
            Best regards,<br>
            <strong>{{ config('app.name') }} Team</strong>
        </p>
    </div>
</body>
</html>

