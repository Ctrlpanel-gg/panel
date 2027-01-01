<?php

namespace App\Extensions\PaymentGateways\Stripe\Services;

use App\Models\Payment;
use App\Traits\HandlesGatewayPayments;
use App\Extensions\PaymentGateways\Stripe\Support\StripeMoney;
use Illuminate\Support\Facades\Log;
use Stripe\Event;

final class StripePaymentProcessor
{
    use HandlesGatewayPayments;

    public function __construct(private StripeClientFactory $stripeClientFactory)
    {
    }

    public function processWebhookEvent(Event $event): void
    {
        switch ($event->type) {
            case 'payment_intent.processing':
            case 'payment_intent.payment_failed':
                $this->handleStripePaymentAttempt($event->data->object);
                break;
            case 'payment_intent.succeeded':
                $this->handleStripePaymentSucceeded($event->data->object);
                break;
            case 'payment_intent.canceled':
                $this->handleStripePaymentCanceled($event->data->object);
                break;
            case 'checkout.session.completed':
            case 'checkout.session.async_payment_succeeded':
                $this->handleStripeCheckoutSessionSucceeded($event->data->object);
                break;
            case 'checkout.session.async_payment_failed':
                $this->handleStripeCheckoutSessionFailure($event->data->object);
                break;
            case 'checkout.session.expired':
                $this->handleStripeCheckoutSessionExpired($event->data->object);
                break;
            default:
                break;
        }
    }

    public function handleStripePaymentSucceeded(object $paymentIntent): void
    {
        $paymentId = (string) ($paymentIntent->metadata->payment_id ?? '');
        if ($paymentId === '') {
            Log::warning('Stripe webhook payment intent missing payment_id metadata', [
                'payment_intent_id' => $paymentIntent->id ?? null,
            ]);
            return;
        }

        $payment = Payment::query()
            ->whereKey($paymentId)
            ->where('payment_method', 'Stripe')
            ->first();

        if (!$payment) {
            Log::warning('Stripe webhook payment lookup failed', [
                'payment_id' => $paymentId,
                'payment_intent_id' => $paymentIntent->id ?? null,
            ]);
            return;
        }

        if (!$this->isValidStripePaymentPayload($payment, $paymentIntent)) {
            Log::warning('Stripe webhook payment intent validation failed', [
                'payment_id' => $payment->id,
                'payment_intent_id' => $paymentIntent->id ?? null,
                'payment_currency' => $payment->currency_code,
                'webhook_currency' => $paymentIntent->currency ?? null,
                'amount_received' => $paymentIntent->amount_received ?? null,
                'expected_total' => $payment->total_price,
            ]);
            return;
        }

        self::completePayment($payment->id, $paymentIntent->id ?? null);
    }

    public function isValidStripePaymentPayload(Payment $payment, object $paymentIntent): bool
    {
        $currency = strtoupper((string) ($paymentIntent->currency ?? ''));
        $expectedCurrency = strtoupper($payment->currency_code);
        $amountReceived = $paymentIntent->amount_received ?? null;
        $metadataPaymentId = (string) ($paymentIntent->metadata->payment_id ?? '');
        $expectedAmount = StripeMoney::toStripeAmount((int) $payment->total_price, $payment->currency_code);

        return $metadataPaymentId === (string) $payment->id
            && $currency !== ''
            && $currency === $expectedCurrency
            && is_numeric($amountReceived)
            && (int) $amountReceived === $expectedAmount
            && $this->isCorrectLivemode($paymentIntent);
    }

    public function isCheckoutSessionForPayment(Payment $payment, object $session): bool
    {
        return $this->isStripeCheckoutSessionForPayment($payment, $session)
            && (string) ($session->metadata->payment_id ?? '') === (string) $payment->id;
    }

    public function isCheckoutSessionValidForPayment(Payment $payment, object $session): bool
    {
        return $this->isCheckoutSessionForPayment($payment, $session)
            && $this->isValidStripeCheckoutSessionPayload($payment, $session);
    }

    public function getCheckoutSessionPaymentIntentId(object $session): ?string
    {
        return $this->getStripePaymentIntentId($session);
    }

    public function recheckPayment(Payment $payment): void
    {
        $stripeClient = $this->stripeClientFactory->create();
        try {
            $sessionId = $payment->stripe_checkout_session_id;
            if (empty($sessionId) && str_starts_with((string) $payment->payment_id, 'cs_')) {
                $sessionId = $payment->payment_id;
            }

            if (!empty($sessionId)) {
                $session = $stripeClient->checkout->sessions->retrieve($sessionId);
                if (!$this->isStripeCheckoutSessionForPayment($payment, $session)) {
                    return;
                }

                if (($session->status ?? null) === 'expired') {
                    self::setPaymentCanceled($payment->id, $this->getStripePaymentIntentId($session));
                    return;
                }

                if (!$this->isValidStripeCheckoutSessionPayload($payment, $session)) {
                    Log::warning('Stripe Checkout session recheck failed amount or currency validation', [
                        'payment_id' => $payment->id,
                        'session_id' => $sessionId,
                        'currency' => $session->currency ?? null,
                        'amount_total' => $session->amount_total ?? null,
                        'expected_total' => $payment->total_price,
                    ]);
                    return;
                }

                if (($session->payment_status ?? null) === 'paid') {
                    self::completePayment($payment->id, $this->getStripePaymentIntentId($session));
                } elseif (($session->status ?? null) === 'complete') {
                    self::setPaymentProcessing($payment->id, $this->getStripePaymentIntentId($session));
                }

                return;
            }

            if (empty($payment->payment_id)) {
                return;
            }

            $paymentIntent = $stripeClient->paymentIntents->retrieve($payment->payment_id);
            $paymentId = (string) ($paymentIntent->metadata->payment_id ?? '');
            if ($paymentId !== (string) $payment->id || !$this->isCorrectLivemode($paymentIntent)) {
                Log::warning('Stripe PaymentIntent recheck did not match the local payment', [
                    'payment_id' => $payment->id,
                    'payment_intent_id' => $paymentIntent->id ?? null,
                ]);
                return;
            }

            if ($paymentIntent->status === 'succeeded') {
                $this->handleStripePaymentSucceeded($paymentIntent);
            } elseif ($paymentIntent->status === 'canceled') {
                self::setPaymentCanceled($payment->id, $paymentIntent->id);
            } elseif (in_array($paymentIntent->status, ['processing', 'requires_action', 'requires_confirmation', 'requires_payment_method'], true)) {
                self::setPaymentProcessing($payment->id, $paymentIntent->id);
            }
        } catch (\Throwable $e) {
            Log::error('Stripe recheck failed', [
                'payment_id' => $payment->id,
                'gateway_id' => $payment->payment_id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function handleStripePaymentAttempt(object $paymentIntent): void
    {
        $payment = $this->findStripePayment($paymentIntent);
        if (!$payment || !$this->isCorrectLivemode($paymentIntent)) {
            return;
        }

        self::setPaymentProcessing($payment->id, $paymentIntent->id ?? null);
    }

    private function handleStripePaymentCanceled(object $paymentIntent): void
    {
        $payment = $this->findStripePayment($paymentIntent);
        if (!$payment || !$this->isCorrectLivemode($paymentIntent)) {
            return;
        }

        self::setPaymentCanceled($payment->id, $paymentIntent->id ?? null);
    }

    private function handleStripeCheckoutSessionSucceeded(object $session): void
    {
        $payment = $this->findStripePayment($session);
        if (!$payment || !$this->isStripeCheckoutSessionForPayment($payment, $session)) {
            return;
        }

        if (!$this->isValidStripeCheckoutSessionPayload($payment, $session)) {
            Log::warning('Stripe Checkout session validation failed', [
                'payment_id' => $payment->id,
                'session_id' => $session->id ?? null,
                'currency' => $session->currency ?? null,
                'amount_total' => $session->amount_total ?? null,
                'expected_total' => $payment->total_price,
            ]);
            return;
        }

        $paymentIntentId = $this->getStripePaymentIntentId($session);
        if (($session->payment_status ?? null) === 'paid') {
            self::completePayment($payment->id, $paymentIntentId);
            return;
        }

        self::setPaymentProcessing($payment->id, $paymentIntentId);
    }

    private function handleStripeCheckoutSessionFailure(object $session): void
    {
        $payment = $this->findStripePayment($session);
        if (!$payment || !$this->isStripeCheckoutSessionForPayment($payment, $session)) {
            return;
        }

        self::setPaymentProcessing($payment->id, $this->getStripePaymentIntentId($session));

        Log::info('Stripe reported an asynchronous payment failure for this Checkout session. The payment can still be retried.', [
            'payment_id' => $payment->id,
            'session_id' => $session->id ?? null,
            'payment_intent_id' => $this->getStripePaymentIntentId($session),
        ]);
    }

    private function handleStripeCheckoutSessionExpired(object $session): void
    {
        $payment = $this->findStripePayment($session);
        if (!$payment || !$this->isStripeCheckoutSessionForPayment($payment, $session)) {
            return;
        }

        self::setPaymentCanceled($payment->id, $this->getStripePaymentIntentId($session));
    }

    private function findStripePayment(object $stripeObject): ?Payment
    {
        $paymentId = (string) ($stripeObject->metadata->payment_id ?? '');
        if ($paymentId === '') {
            Log::warning('Stripe webhook object is missing payment_id metadata', [
                'stripe_object_id' => $stripeObject->id ?? null,
            ]);

            return null;
        }

        $payment = Payment::query()
            ->whereKey($paymentId)
            ->where('payment_method', 'Stripe')
            ->first();

        if (!$payment) {
            Log::warning('Stripe webhook payment lookup failed', [
                'payment_id' => $paymentId,
                'stripe_object_id' => $stripeObject->id ?? null,
            ]);
        }

        return $payment;
    }

    private function isStripeCheckoutSessionForPayment(Payment $payment, object $session): bool
    {
        if (($session->mode ?? null) !== 'payment'
            || (string) ($session->metadata->payment_id ?? '') !== (string) $payment->id
            || !$this->isCorrectLivemode($session)) {
            return false;
        }

        $expectedSessionId = $payment->stripe_checkout_session_id;
        if (empty($expectedSessionId) && str_starts_with((string) $payment->payment_id, 'cs_')) {
            $expectedSessionId = $payment->payment_id;
        }

        if (!empty($expectedSessionId) && $expectedSessionId !== ($session->id ?? null)) {
            Log::warning('Stripe Checkout session does not match the stored session', [
                'payment_id' => $payment->id,
                'stored_session_id' => $expectedSessionId,
                'incoming_session_id' => $session->id ?? null,
            ]);

            return false;
        }

        $storedPaymentIntentId = (string) $payment->payment_id;
        $sessionPaymentIntentId = $this->getStripePaymentIntentId($session);
        if (str_starts_with($storedPaymentIntentId, 'pi_')
            && ($sessionPaymentIntentId === null || $storedPaymentIntentId !== $sessionPaymentIntentId)) {
            Log::warning('Stripe Checkout session does not match the stored PaymentIntent', [
                'payment_id' => $payment->id,
                'stored_payment_intent_id' => $storedPaymentIntentId,
                'incoming_payment_intent_id' => $sessionPaymentIntentId,
            ]);

            return false;
        }

        return true;
    }

    private function isValidStripeCheckoutSessionPayload(Payment $payment, object $session): bool
    {
        return strtoupper((string) ($session->currency ?? '')) === strtoupper($payment->currency_code)
            && is_numeric($session->amount_total ?? null)
            && (int) $session->amount_total === StripeMoney::toStripeAmount((int) $payment->total_price, $payment->currency_code);
    }

    private function getStripePaymentIntentId(object $stripeObject): ?string
    {
        $paymentIntent = $stripeObject->payment_intent ?? null;
        if (is_object($paymentIntent)) {
            $paymentIntent = $paymentIntent->id ?? null;
        }

        return is_string($paymentIntent) && $paymentIntent !== '' ? $paymentIntent : null;
    }

    private function isCorrectLivemode(object $stripeObject): bool
    {
        return isset($stripeObject->livemode)
            && (bool) $stripeObject->livemode === $this->stripeClientFactory->isLiveMode();
    }
}
