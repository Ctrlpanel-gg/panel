<?php

namespace App\Extensions\PaymentGateways\Stripe\Services;

use Illuminate\Support\Facades\Log;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

final class StripeWebhookVerifier
{
    public function verify(string $payload, string $signatureHeader, string $endpointSecret): ?Event
    {
        if ($endpointSecret === '') {
            Log::error('Stripe webhook signing secret is empty');

            return null;
        }

        try {
            return Webhook::constructEvent($payload, $signatureHeader, $endpointSecret);
        } catch (SignatureVerificationException $e) {
            Log::warning('Stripe webhook signature verification failed', [
                'error' => $e->getMessage(),
            ]);

            return null;
        } catch (\UnexpectedValueException $e) {
            Log::warning('Stripe webhook payload could not be parsed', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
