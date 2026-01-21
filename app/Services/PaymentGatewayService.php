<?php

namespace App\Services;

use App\Models\AdminSetting;

class PaymentGatewayService
{
    /**
     * Get Flutterwave public key (from database or config)
     */
    public static function getFlutterwavePublicKey(): ?string
    {
        $paymentSettings = AdminSetting::getValue('admin_settings_payment', []);
        if (!empty($paymentSettings['flutterwave_public_key'])) {
            return $paymentSettings['flutterwave_public_key'];
        }
        
        // Fall back to .env config
        return config('services.flutterwave.public_key');
    }

    /**
     * Get Flutterwave secret key (from database or config)
     */
    public static function getFlutterwaveSecretKey(): ?string
    {
        $paymentSettings = AdminSetting::getValue('admin_settings_payment', []);
        if (!empty($paymentSettings['flutterwave_secret_key'])) {
            return $paymentSettings['flutterwave_secret_key'];
        }
        
        // Fall back to .env config
        return config('services.flutterwave.secret_key');
    }

    /**
     * Get Flutterwave encryption key (from database or config)
     */
    public static function getFlutterwaveEncryptionKey(): ?string
    {
        $paymentSettings = AdminSetting::getValue('admin_settings_payment', []);
        if (!empty($paymentSettings['flutterwave_encryption_key'])) {
            return $paymentSettings['flutterwave_encryption_key'];
        }
        
        // Fall back to .env config
        return config('services.flutterwave.encryption_key');
    }

    /**
     * Get Stripe publishable key (from database or config)
     */
    public static function getStripePublishableKey(): ?string
    {
        $paymentSettings = AdminSetting::getValue('admin_settings_payment', []);
        if (!empty($paymentSettings['stripe_publishable_key'])) {
            return $paymentSettings['stripe_publishable_key'];
        }
        
        // Fall back to .env config
        return config('services.stripe.publishable_key');
    }

    /**
     * Get Stripe secret key (from database or config)
     */
    public static function getStripeSecretKey(): ?string
    {
        $paymentSettings = AdminSetting::getValue('admin_settings_payment', []);
        if (!empty($paymentSettings['stripe_secret_key'])) {
            return $paymentSettings['stripe_secret_key'];
        }
        
        // Fall back to .env config
        return config('services.stripe.secret_key');
    }

    /**
     * Get Stripe exchange rate (from database or config)
     */
    public static function getStripeExchangeRate(): float
    {
        $paymentSettings = AdminSetting::getValue('admin_settings_payment', []);
        if (isset($paymentSettings['stripe_exchange_rate']) && $paymentSettings['stripe_exchange_rate'] > 0) {
            return (float) $paymentSettings['stripe_exchange_rate'];
        }
        
        // Fall back to .env config
        return (float) config('services.stripe.exchange_rate', 1500);
    }

    /**
     * Get all Flutterwave keys as array
     */
    public static function getFlutterwaveKeys(): array
    {
        return [
            'public_key' => self::getFlutterwavePublicKey(),
            'secret_key' => self::getFlutterwaveSecretKey(),
            'encryption_key' => self::getFlutterwaveEncryptionKey(),
        ];
    }

    /**
     * Get all Stripe keys as array
     */
    public static function getStripeKeys(): array
    {
        return [
            'publishable_key' => self::getStripePublishableKey(),
            'secret_key' => self::getStripeSecretKey(),
            'exchange_rate' => self::getStripeExchangeRate(),
        ];
    }
}
