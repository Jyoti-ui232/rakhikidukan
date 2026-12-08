<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('shipping_zone_country', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipping_zone_id')->constrained()->cascadeOnDelete();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->unique(['shipping_zone_id', 'country_id'], 'ship_zone_country_unique');
        });

        if (! Schema::hasColumn('shipping_rates', 'shipping_zone_id')) {
            Schema::table('shipping_rates', function (Blueprint $table) {
                $table->foreignId('shipping_zone_id')->nullable()->after('country_id')->constrained()->nullOnDelete();
            });
        }

        Schema::create('postal_code_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->string('pattern', 64)->nullable();
            $table->string('postal_from', 32)->nullable();
            $table->string('postal_to', 32)->nullable();
            $table->boolean('is_serviceable')->default(true)->index();
            $table->unsignedSmallInteger('extra_days')->nullable();
            $table->decimal('extra_fee', 12, 2)->nullable();
            $table->string('label')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->index(['country_id', 'is_active']);
        });

        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('provider', 64)->default('manual');
            $table->string('tracking_url_template')->nullable();
            $table->json('config')->nullable();
            $table->boolean('supports_booking')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 32)->default('draft')->index();
            $table->string('tracking_number')->nullable()->index();
            $table->string('provider_shipment_id')->nullable()->index();
            $table->string('label_path')->nullable();
            $table->string('label_url')->nullable();
            $table->boolean('booking_confirmed')->default(false);
            $table->json('booking_payload')->nullable();
            $table->json('provider_response')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
            $table->index(['order_id', 'status']);
        });

        Schema::create('shipment_tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->string('status', 64);
            $table->string('description')->nullable();
            $table->string('location')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->json('payload')->nullable();
            $table->boolean('from_provider')->default(false);
            $table->timestamps();
            $table->index(['shipment_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_tracking_events');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('couriers');
        Schema::dropIfExists('postal_code_rules');

        if (Schema::hasColumn('shipping_rates', 'shipping_zone_id')) {
            Schema::table('shipping_rates', function (Blueprint $table) {
                $table->dropConstrainedForeignId('shipping_zone_id');
            });
        }

        Schema::dropIfExists('shipping_zone_country');
        Schema::dropIfExists('shipping_zones');
    }
};
