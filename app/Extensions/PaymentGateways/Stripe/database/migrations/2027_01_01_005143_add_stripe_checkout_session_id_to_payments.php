<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('stripe_checkout_session_id')->nullable()->after('payment_id');
        });

        DB::table('payments')
            ->where('payment_method', 'Stripe')
            ->where('payment_id', 'like', 'cs_%')
            ->update([
                'stripe_checkout_session_id' => DB::raw('payment_id'),
                'payment_id' => null,
            ]);
    }

    public function down(): void
    {
        DB::table('payments')
            ->where('payment_method', 'Stripe')
            ->whereNull('payment_id')
            ->whereNotNull('stripe_checkout_session_id')
            ->update([
                'payment_id' => DB::raw('stripe_checkout_session_id'),
            ]);

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('stripe_checkout_session_id');
        });
    }
};
