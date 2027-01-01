<?php

namespace App\Extensions\PaymentGateways\Stripe\Services;

use App\Extensions\PaymentGateways\Stripe\StripeSettings;
use RuntimeException;
use Stripe\StripeClient;

final class StripeClientFactory
{
    public function create(): StripeClient
    {
        return new StripeClient($this->apiSecret());
    }

    public function apiSecret(): string
    {
        $settings = new StripeSettings();
        $secret = config('app.env') === 'local'
            ? $settings->test_secret_key
            : $settings->secret_key;

        if (!is_string($secret) || trim($secret) === '') {
            throw new RuntimeException('Stripe API secret key is not configured for this environment');
        }

        return trim($secret);
    }

    public function webhookSigningSecret(): ?string
    {
        $settings = new StripeSettings();
        $secret = config('app.env') === 'local'
            ? $settings->test_webhook_signing_secret
            : $settings->webhook_signing_secret;

        return is_string($secret) && trim($secret) !== '' ? trim($secret) : null;
    }

    public function isLiveMode(): bool
    {
        return config('app.env') !== 'local';
    }
}
