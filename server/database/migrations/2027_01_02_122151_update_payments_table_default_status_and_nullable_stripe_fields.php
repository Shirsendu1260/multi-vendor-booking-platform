<?php

use App\PaymentStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // New payment rows start pending until Stripe authorizes the payment.
            $table->string('status', 30)
                ->default(PaymentStatusEnum::PENDING->value)
                ->comment('pending, authorized, captured, refunded, partially_refunded, failed')
                ->change();

            // These Stripe IDs are only available after the customer confirms the payment.
            $table->string('stripe_customer_id', 500)->nullable()->change();
            $table->string('stripe_payment_method_id', 500)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('status', 30)
                ->default(PaymentStatusEnum::AUTHORIZED->value)
                ->comment('authorized, captured, refunded, partially_refunded, failed')
                ->change();

            $table->string('stripe_customer_id', 500)->nullable(false)->change();
            $table->string('stripe_payment_method_id', 500)->nullable(false)->change();
        });
    }
};
