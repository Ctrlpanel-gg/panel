<?php

namespace App\Extensions\PaymentGateways\Stripe\Services;

use App\Extensions\PaymentGateways\Stripe\StripeExtension;
use App\Extensions\PaymentGateways\Stripe\Support\StripeMoney;
use App\Models\Payment;
use App\Models\ShopProduct;
use Illuminate\Support\Facades\Log;
use RuntimeException;

final class StripeCheckoutService
{
    public function __construct(private StripeClientFactory $stripeClientFactory)
    {
    }

    public function createCheckoutUrl(Payment $payment, ShopProduct $shopProduct, int $totalPrice): string
    {
        $currency = strtoupper($shopProduct->currency_code);
        $availability = StripeExtension::isAvailableForCheckoutAmount($currency, $totalPrice);
        if (!$availability['available']) {
            Log::warning('Stripe getRedirectUrl rejected due to invalid price amount', [
                'payment_id' => $payment->id,
                'currency_code' => $currency,
                'total_price' => $totalPrice,
                'reason' => $availability['reason'],
            ]);
            throw new RuntimeException('Invalid Stripe price amount');
        }

        $stripeClient = $this->stripeClientFactory->create();
        $taxAmount = StripeMoney::toStripeAmount((int) $payment->tax_value, $currency);
        $feeAmount = StripeMoney::toStripeAmount((int) $payment->fee, $currency);
        $productAmount = StripeMoney::toStripeAmount($totalPrice, $currency) - $taxAmount - $feeAmount;

        if ($productAmount < 0) {
            throw new RuntimeException('Stripe line item amounts exceed the payment total');
        }

        $lineItems = [[
            'price_data' => [
                'currency' => strtolower($currency),
                'product_data' => [
                    'name' => $shopProduct->display,
                    'description' => $shopProduct->description,
                ],
                'unit_amount' => $productAmount,
            ],
            'quantity' => 1,
        ]];

        if ($taxAmount > 0) {
            $lineItems[] = [
                'price_data' => [
                    'currency' => strtolower($currency),
                    'product_data' => [
                        'name' => __('Tax'),
                        'description' => $shopProduct->getTaxPercent() . '%',
                    ],
                    'unit_amount' => $taxAmount,
                ],
                'quantity' => 1,
            ];
        }

        if ($feeAmount > 0) {
            $lineItems[] = [
                'price_data' => [
                    'currency' => strtolower($currency),
                    'product_data' => [
                        'name' => __('Payment fee'),
                        'description' => __('Fee charged for using this payment method'),
                    ],
                    'unit_amount' => $feeAmount,
                ],
                'quantity' => 1,
            ];
        }

        $existingSessionId = $payment->stripe_checkout_session_id;
        if (!empty($existingSessionId)) {
            $existingSession = $stripeClient->checkout->sessions->retrieve($existingSessionId);
            if ($existingSession->status !== 'expired') {
                if (!empty($existingSession->url)) {
                    return $existingSession->url;
                }

                return route('payment.StripeSuccess', ['payment' => $payment->id])
                    . '&session_id=' . urlencode($existingSessionId);
            }
        }

        $session = $stripeClient->checkout->sessions->create([
            'metadata' => [
                'payment_id' => $payment->id,
            ],
            'line_items' => $lineItems,
            'mode' => 'payment',
            'success_url' => route('payment.StripeSuccess', ['payment' => $payment->id]) . '&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('payment.Cancel'),
            'payment_intent_data' => [
                'metadata' => [
                    'payment_id' => $payment->id,
                ],
            ],
        ], [
            'idempotency_key' => 'checkout-' . $payment->id . '-' . substr(hash('sha256', (string) $existingSessionId), 0, 16),
        ]);

        $payment->stripe_checkout_session_id = $session->id;
        $payment->save();

        if (empty($session->url)) {
            throw new RuntimeException('Stripe did not return a Checkout URL');
        }

        return $session->url;
    }
}
