# Guest Checkout Implementation Summary

## Overview
This document outlines the comprehensive guest checkout system that allows users to shop and checkout without requiring account registration, with automatic user account creation after successful payment.

## Database Changes

### 1. New Table: `guest_sessions`
- Stores guest session information
- Tracks guest activity and conversion status
- Fields:
  - `session_id` (unique, secure identifier)
  - `ip_address`, `user_agent` (for tracking)
  - `email`, `phone` (collected at checkout)
  - `last_activity`, `expires_at` (for cleanup)
  - `converted_to_user` (boolean flag)
  - `user_id` (if converted)

### 2. Modified Table: `buyer_orders`
- Added `guest_session_id` (nullable foreign key)
- Added `guest_email`, `guest_phone`, `guest_name` (for guest orders)
- `buyer_id` remains but can be null for guest orders

## Key Components

### 1. Models

#### `GuestSession` Model
- `getOrCreateSession()` - Creates or retrieves guest session
- `updateContactInfo()` - Updates email/phone at checkout
- `isExpired()` - Checks if session expired
- Relationships: `orders()`, `user()`

#### `BuyerOrder` Model (Updated)
- `isGuestOrder()` - Checks if order is from guest
- `getCustomerEmail()`, `getCustomerPhone()`, `getCustomerName()` - Unified accessors
- `guestSession()` - Relationship to guest session

### 2. Controllers

#### `GuestCheckoutController`
- `index()` - Shows checkout page with address form
- `store()` - Processes checkout, creates orders
- `success()` - Shows success page

#### `GuestPaymentController`
- `initialize()` - Initializes Flutterwave/Stripe payment
- `callback()` - Handles payment callback
- `webhook()` - Handles payment webhooks
- `handleStripeCallback()` - Stripe-specific callback
- `handleFlutterwaveCallback()` - Flutterwave-specific callback

### 3. Services

#### `GuestToUserConverter`
- `convertGuestToUser()` - Main conversion logic
- `attachOrdersToUser()` - Attaches guest orders to user
- `sendOrderConfirmationEmail()` - Sends confirmation email
- `sendWelcomeEmail()` - Sends welcome email with password setup

### 4. Middleware

#### `InitializeGuestSession`
- Automatically creates guest session for non-authenticated users
- Sets guest session cookie
- Applied to public routes

### 5. Commands

#### `CleanupExpiredGuestSessions`
- Cleans up expired guest sessions (default: 30 days)
- Preserves orders but removes session references
- Run via: `php artisan guest:sessions:cleanup`

## Routes

### Guest Routes (No Auth Required)
```
GET  /guest/cart                    - View cart
POST /guest/cart                    - Add to cart
PUT  /guest/cart/{index}            - Update cart item
DELETE /guest/cart/{index}          - Remove cart item
POST /guest/cart/clear              - Clear cart
GET  /guest/cart/count              - Get cart count

GET  /guest/checkout                - Checkout page
POST /guest/checkout                - Process checkout
GET  /guest/checkout/success        - Success page

GET/POST /guest/payment/initialize - Initialize payment
GET  /guest/payment/callback        - Payment callback
POST /guest/payment/webhook         - Payment webhook
```

## Flow

### 1. Guest Browsing
- User visits site without login
- `InitializeGuestSession` middleware creates session
- Guest session ID stored in cookie
- Cart stored in cookie (`guest_cart`)

### 2. Checkout Process
1. User clicks checkout
2. `GuestCheckoutController@index` shows address form
3. User fills email, phone, shipping address
4. `GuestCheckoutController@store` creates orders with:
   - `buyer_id` = null
   - `guest_session_id` = current session
   - `guest_email`, `guest_phone`, `guest_name` filled
5. If payment required, redirects to payment
6. If cash on delivery, shows success

### 3. Payment Process
1. `GuestPaymentController@initialize` creates payment session
2. User completes payment on gateway
3. Gateway redirects to callback
4. `GuestPaymentController@callback` verifies payment
5. On success:
   - Updates orders: `payment_status = 'paid'`, `status = 'processing'`
   - Calls `GuestToUserConverter` to convert guest to user
   - Clears guest cart
   - Regenerates session ID for security
   - Redirects to success page

### 4. Guest to User Conversion
1. After successful payment, `GuestToUserConverter` checks:
   - If email exists → attach orders to existing user
   - If email doesn't exist → create new user account
2. New user gets:
   - Email, phone, name from checkout
   - Random password (sent via email)
   - Password reset link
   - Role = 'customer'
3. Orders updated:
   - `buyer_id` set to user ID
   - `guest_session_id` set to null (kept for historical tracking)
4. Guest session marked as converted

## Security Features

1. **Session Security**
   - Secure session ID generation (40 chars + timestamp)
   - Session ID regenerated after checkout
   - Sessions expire after 30 days

2. **Data Protection**
   - Guest session ID not exposed publicly
   - Orders linked via foreign key (not exposed)
   - Email uniqueness checked only on conversion

3. **Payment Security**
   - Payment verification via gateway APIs
   - Transaction IDs stored securely
   - Webhook signature verification (recommended)

## Vendor Integration

- Vendor orders work normally with guest orders
- `VendorOrder` model already supports guest orders (uses `customer_name`, `customer_email`, `customer_phone`)
- Vendors see orders normally in dashboard
- No special handling needed for vendors

## Email Notifications

### Order Confirmation
- Sent to guest email after successful payment
- Includes order numbers and confirmation

### Welcome Email (New Users)
- Sent when guest account is created
- Includes:
  - Temporary password
  - Password reset link
  - Order confirmation

## Maintenance

### Cleanup Command
Run daily via scheduler:
```php
// In app/Console/Kernel.php or routes/console.php
$schedule->command('guest:sessions:cleanup')->daily();
```

### Session Expiration
- Default: 30 days
- Configurable via command option: `--days=30`
- Expired sessions cleaned up automatically

## Frontend Pages Needed

1. **Guest Checkout Page** (`resources/js/pages/guest/checkout/Index.vue`)
   - Address form (email, phone, shipping address)
   - Payment method selection
   - Order summary
   - Coupon code input

2. **Payment Redirect Page** (`resources/js/pages/guest/payment/Checkout.vue`)
   - Shows payment gateway iframe/redirect

3. **Stripe Redirect Page** (`resources/js/pages/guest/payment/StripeRedirect.vue`)
   - Handles Stripe redirect

4. **Success Page** (`resources/js/pages/guest/checkout/Success.vue`)
   - Order confirmation
   - Account creation notification (if applicable)
   - Order tracking links

## Testing Checklist

- [ ] Guest can browse products
- [ ] Guest can add items to cart
- [ ] Cart persists across page refreshes
- [ ] Guest can proceed to checkout
- [ ] Checkout form validates email/phone
- [ ] Orders created with guest_session_id
- [ ] Payment initialization works
- [ ] Payment callback updates orders
- [ ] Guest converted to user after payment
- [ ] Orders attached to user account
- [ ] Email notifications sent
- [ ] Guest cart cleared after checkout
- [ ] Session ID regenerated after checkout
- [ ] Vendor orders created correctly
- [ ] Expired sessions cleaned up

## Notes

1. **Backward Compatibility**: Existing buyer checkout flow remains unchanged
2. **Database**: `buyer_id` nullable change may require manual migration on some databases
3. **Email Templates**: Basic email notifications implemented; can be enhanced with proper Mailable classes
4. **Analytics**: Guest conversion tracking can be added to analytics service
5. **Coupons**: Guest checkout supports coupon codes (same as buyer checkout)

## Next Steps

1. Create frontend Vue pages for checkout flow
2. Add email templates (Mailable classes)
3. Add analytics tracking for guest conversions
4. Test payment gateways (Flutterwave & Stripe)
5. Set up scheduled cleanup command
6. Add unit tests for conversion logic

