<?php

namespace App\Extensions\PaymentGateways\Stripe;

use App\Classes\PaymentExtension;
use App\Extensions\PaymentGateways\Stripe\Services\StripeCheckoutService;
use App\Extensions\PaymentGateways\Stripe\Services\StripeClientFactory;
use App\Extensions\PaymentGateways\Stripe\Services\StripePaymentProcessor;
use App\Extensions\PaymentGateways\Stripe\Services\StripeWebhookVerifier;
use App\Extensions\PaymentGateways\Stripe\Support\StripeMoney;
use App\Models\Payment;
use App\Models\ShopProduct;
use Stripe\Event;
use Stripe\StripeClient;

class StripeExtension extends PaymentExtension
{
    public static function getConfig(): array
    {
        return [
            "name" => "Stripe",
            "RoutesIgnoreCsrf" => [
                "payment/StripeWebhooks",
            ],
        ];
    }

    public static function getPermissions(): array
    {
        return [
            'View Stripe Settings' => 'settings.stripe.read',
            'Manage Stripe Settings' => 'settings.stripe.write',
        ];
    }

    public static function getRedirectUrl(Payment $payment, ShopProduct $shopProduct, int $totalPrice): string
    {
        return app(StripeCheckoutService::class)->createCheckoutUrl($payment, $shopProduct, $totalPrice);
    }

    public static function handleStripePaymentSucceeded(object $paymentIntent): void
    {
        app(StripePaymentProcessor::class)->handleStripePaymentSucceeded($paymentIntent);
    }

    public static function isValidStripePaymentPayload(Payment $payment, object $paymentIntent): bool
    {
        return app(StripePaymentProcessor::class)->isValidStripePaymentPayload($payment, $paymentIntent);
    }

    public static function verifyWebhookSignature(string $payload, string $sigHeader, string $endpointSecret): ?Event
    {
        return app(StripeWebhookVerifier::class)->verify($payload, $sigHeader, $endpointSecret);
    }

    public static function processWebhookEvent(Event $event): void
    {
        app(StripePaymentProcessor::class)->processWebhookEvent($event);
    }

    public static function isCheckoutSessionForPayment(Payment $payment, object $session): bool
    {
        return app(StripePaymentProcessor::class)->isCheckoutSessionForPayment($payment, $session);
    }

    public static function isCheckoutSessionValidForPayment(Payment $payment, object $session): bool
    {
        return app(StripePaymentProcessor::class)->isCheckoutSessionValidForPayment($payment, $session);
    }

    public static function getCheckoutSessionPaymentIntentId(object $session): ?string
    {
        return app(StripePaymentProcessor::class)->getCheckoutSessionPaymentIntentId($session);
    }

    public static function supportsRecheck(): bool
    {
        return true;
    }

    public static function recheckPayment(Payment $payment): void
    {
        app(StripePaymentProcessor::class)->recheckPayment($payment);
    }

    public static function getStripeClient(): StripeClient
    {
        return app(StripeClientFactory::class)->create();
    }

    public static function getStripeSecret(): string
    {
        return app(StripeClientFactory::class)->apiSecret();
    }

    public static function getStripeEndpointSecret(): ?string
    {
        return app(StripeClientFactory::class)->webhookSigningSecret();
    }

    /**
     * @return array{available: bool, reason: string|null}
     */
    public static function isAvailableForCheckoutAmount(string $currencyCode, int $totalPrice): array
    {
        $currency = strtoupper($currencyCode);
        if (!StripeMoney::supportsCurrency($currency)) {
            return [
                'available' => false,
                'reason' => __('This payment gateway does not support the :currency currency', ['currency' => $currency]),
            ];
        }

        if ($totalPrice <= 0 || StripeMoney::toStripeAmount($totalPrice, $currency) <= 0) {
            return [
                'available' => false,
                'reason' => __('This payment gateway requires a positive charge amount'),
            ];
        }

        $minimum = StripeMoney::minimumPriceInMilliUnits($currency);
        if ($minimum !== null && $totalPrice < $minimum) {
            return [
                'available' => false,
                'reason' => __('This payment gateway requires a minimum order of :amount', [
                    'amount' => self::currencyHelper()->formatToCurrency($minimum, $currency),
                ]),
            ];
        }

        return ['available' => true, 'reason' => null];
    }

    /**
     * @return array<int, string>
     */
    public static function getSupportedCurrencies(): array
    {
        return StripeMoney::supportedCurrencies();
    }

    public static function getMinimumPrice(string $currencyCode): ?float
    {
        return StripeMoney::minimumPrice($currencyCode);
    }

    public static function convertAmount(int $amount, string $currency): int
    {
        return StripeMoney::toStripeAmount($amount, $currency);
    }
}
