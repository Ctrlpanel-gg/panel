<?php

namespace App\Traits;

use App\Enums\PaymentStatus;
use App\Events\PaymentEvent;
use App\Events\UserUpdateCreditsEvent;
use App\Models\Payment;
use App\Models\ShopProduct;
use App\Models\User;
use App\Notifications\ConfirmPaymentNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

trait HandlesGatewayPayments
{
    protected static function ensureAuthenticatedPaymentOwner(Payment $payment): void
    {
        $userId = Auth::id();

        if (!$userId || (int) $payment->user_id !== (int) $userId) {
            abort(403);
        }
    }

    protected static function setPaymentProcessing(string $paymentId, ?string $gatewayPaymentId = null): void
    {
        DB::transaction(function () use ($paymentId, $gatewayPaymentId) {
            $payment = Payment::query()->whereKey($paymentId)->lockForUpdate()->firstOrFail();

            if (in_array($payment->status, [PaymentStatus::PAID, PaymentStatus::CANCELED, PaymentStatus::REFUNDED], true)) {
                return;
            }

            if (!self::canAttachGatewayPaymentId($payment, $gatewayPaymentId)) {
                return;
            }

            if (!empty($gatewayPaymentId)) {
                $payment->payment_id = $gatewayPaymentId;
            }

            if ($payment->status !== PaymentStatus::PROCESSING || $payment->isDirty('payment_id')) {
                $payment->status = PaymentStatus::PROCESSING;
                $payment->save();
            }
        }, 5);
    }

    protected static function setPaymentCanceled(string $paymentId, ?string $gatewayPaymentId = null): void
    {
        DB::transaction(function () use ($paymentId, $gatewayPaymentId) {
            $payment = Payment::query()->whereKey($paymentId)->lockForUpdate()->firstOrFail();

            if (in_array($payment->status, [PaymentStatus::PAID, PaymentStatus::CANCELED, PaymentStatus::REFUNDED], true)) {
                return;
            }

            if (!self::canAttachGatewayPaymentId($payment, $gatewayPaymentId)) {
                return;
            }

            if (!empty($gatewayPaymentId)) {
                $payment->payment_id = $gatewayPaymentId;
            }

            if ($payment->status !== PaymentStatus::CANCELED || $payment->isDirty('payment_id')) {
                $payment->status = PaymentStatus::CANCELED;
                $payment->save();
            }
        }, 5);
    }

    protected static function completePayment(string $paymentId, ?string $gatewayPaymentId = null): bool
    {
        $paymentCompleted = false;
        $fulfillmentPending = false;

        DB::transaction(function () use ($paymentId, $gatewayPaymentId, &$paymentCompleted, &$fulfillmentPending) {
            $payment = Payment::query()->whereKey($paymentId)->lockForUpdate()->firstOrFail();

            if (in_array($payment->status, [PaymentStatus::CANCELED, PaymentStatus::REFUNDED], true)) {
                return;
            }

            if (!self::canAttachGatewayPaymentId($payment, $gatewayPaymentId)) {
                return;
            }

            if (!empty($gatewayPaymentId)) {
                $payment->payment_id = $gatewayPaymentId;
            }

            if ($payment->status !== PaymentStatus::PAID) {
                $payment->status = PaymentStatus::PAID;
                $payment->save();
                $paymentCompleted = true;

                DB::table('payment_fulfillment_outbox')->insertOrIgnore([
                    'payment_id' => $payment->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } elseif ($payment->isDirty('payment_id')) {
                $payment->save();
            }

            $fulfillmentPending = DB::table('payment_fulfillment_outbox')
                ->where('payment_id', $payment->id)
                ->exists();
        }, 5);

        if (!$fulfillmentPending) {
            return $paymentCompleted;
        }

        $payment = Payment::findOrFail($paymentId);
        $user = User::findOrFail($payment->user_id);
        $shopProduct = ShopProduct::findOrFail($payment->shop_item_product_id);

        $dispatches = [
            'coupon_event_dispatched_at' => $payment->coupon_code
                ? fn () => event(new \App\Events\CouponUsedEvent($payment->coupon_code, $user))
                : null,
            'notification_dispatched_at' => fn () => $user->notify(new ConfirmPaymentNotification($payment)),
            'payment_event_dispatched_at' => fn () => event(new PaymentEvent($user, $payment, $shopProduct)),
            'credits_event_dispatched_at' => fn () => event(new UserUpdateCreditsEvent($user)),
        ];

        foreach ($dispatches as $dispatchedAtColumn => $dispatch) {
            if ($dispatch === null) {
                continue;
            }

            try {
                self::dispatchPaymentFulfillment($payment->id, $dispatchedAtColumn, $dispatch);
            } catch (Throwable $e) {
                Log::error('Payment completion handoff failed and remains retryable.', [
                    'payment_id' => $payment->id,
                    'user_id' => $user->id,
                    'gateway_payment_id' => $payment->payment_id,
                    'handoff' => $dispatchedAtColumn,
                    'error' => $e->getMessage(),
                    'exception' => get_class($e),
                ]);

                report($e);
                throw $e;
            }
        }

        return $paymentCompleted;
    }

    /**
     * @param  callable(): mixed  $dispatch
     */
    protected static function dispatchPaymentFulfillment(string $paymentId, string $dispatchedAtColumn, callable $dispatch): void
    {
        $allowedColumns = [
            'coupon_event_dispatched_at',
            'notification_dispatched_at',
            'payment_event_dispatched_at',
            'credits_event_dispatched_at',
        ];

        if (!in_array($dispatchedAtColumn, $allowedColumns, true)) {
            throw new \InvalidArgumentException('Invalid payment fulfillment outbox column');
        }

        DB::transaction(function () use ($paymentId, $dispatchedAtColumn, $dispatch) {
            $outbox = DB::table('payment_fulfillment_outbox')
                ->where('payment_id', $paymentId)
                ->lockForUpdate()
                ->first();

            if (!$outbox || $outbox->{$dispatchedAtColumn} !== null) {
                return;
            }

            $dispatch();

            DB::table('payment_fulfillment_outbox')
                ->where('payment_id', $paymentId)
                ->update([
                    $dispatchedAtColumn => now(),
                    'updated_at' => now(),
                ]);
        }, 5);
    }

    protected static function canAttachGatewayPaymentId(Payment $payment, ?string $gatewayPaymentId): bool
    {
        if (empty($gatewayPaymentId)) {
            return true;
        }

        if (is_null($payment->payment_id) || $payment->payment_id === $gatewayPaymentId) {
            return true;
        }

        Log::warning('Payment gateway transaction ID mismatch detected.', [
            'payment_id' => $payment->id,
            'stored_gateway_payment_id' => $payment->payment_id,
            'incoming_gateway_payment_id' => $gatewayPaymentId,
        ]);

        return false;
    }
}
