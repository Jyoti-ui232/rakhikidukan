<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('razorpay_order_id')->nullable()->unique()->after('payment_method');
            $table->string('tracking_number')->nullable()->after('notes');
            $table->string('tracking_courier')->nullable()->after('tracking_number');
            $table->string('tracking_url')->nullable()->after('tracking_courier');
            $table->timestamp('paid_at')->nullable()->after('placed_at');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('gateway', 32);
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3);
            $table->string('status', 32)->index();
            $table->string('gateway_order_id')->nullable()->index();
            $table->string('gateway_payment_id')->nullable()->unique();
            $table->string('gateway_signature')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'status']);
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32);
            $table->decimal('amount', 12, 2);
            $table->string('status', 32)->index();
            $table->string('gateway_ref')->nullable()->index();
            $table->json('payload')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 32)->default('razorpay');
            $table->string('event_id')->nullable();
            $table->string('event_type')->nullable()->index();
            $table->string('payload_hash', 64);
            $table->string('status', 32)->default('received')->index();
            $table->json('payload')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'event_id']);
            $table->unique(['provider', 'payload_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('payments');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'razorpay_order_id',
                'tracking_number',
                'tracking_courier',
                'tracking_url',
                'paid_at',
            ]);
        });
    }
};
