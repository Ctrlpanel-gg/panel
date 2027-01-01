<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_fulfillment_outbox', function (Blueprint $table) {
            $table->id();
            $table->string('payment_id')->unique();
            $table->timestamp('coupon_event_dispatched_at')->nullable();
            $table->timestamp('notification_dispatched_at')->nullable();
            $table->timestamp('payment_event_dispatched_at')->nullable();
            $table->timestamp('credits_event_dispatched_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_fulfillment_outbox');
    }
};
