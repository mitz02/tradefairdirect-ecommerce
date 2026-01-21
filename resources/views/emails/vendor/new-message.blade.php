<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Message from Buyer</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #F68B1E;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 8px 8px 0 0;
        }
        .content {
            background-color: #f9f9f9;
            padding: 30px;
            border: 1px solid #ddd;
            border-top: none;
        }
        .message-box {
            background-color: white;
            padding: 20px;
            border-left: 4px solid #F68B1E;
            margin: 20px 0;
        }
        .button {
            display: inline-block;
            background-color: #F68B1E;
            color: white;
            padding: 12px 30px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
        }
        .footer {
            text-align: center;
            padding: 20px;
            color: #666;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>New Message from Buyer</h1>
    </div>
    <div class="content">
        <p>Hello {{ $vendor->store_name }},</p>
        
        <p>You have received a new message from <strong>{{ $buyer->name }}</strong>:</p>
        
        <div class="message-box">
            <p>{{ $message }}</p>
        </div>
        
        <p>Click the button below to view and respond to this message:</p>
        
        <a href="{{ $messageUrl }}" class="button">View Message</a>
        
        <p style="margin-top: 30px;">
            <small>This is an automated notification. Please log in to your vendor dashboard to respond.</small>
        </p>
    </div>
    <div class="footer">
        <p>&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
    </div>
</body>
</html>

