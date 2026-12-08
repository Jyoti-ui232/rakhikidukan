<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 3)->unique();
            $table->string('symbol', 8);
            $table->unsignedTinyInteger('decimal_places')->default(2);
            $table->boolean('is_default')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('iso2', 2)->unique();
            $table->string('iso3', 3)->nullable();
            $table->string('phone_code', 16)->nullable();
            $table->string('flag_path')->nullable();
            $table->foreignId('default_currency_id')->constrained('currencies')->restrictOnDelete();
            $table->boolean('is_default')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('shipping_enabled')->default(true);
            $table->boolean('tax_enabled')->default(false);
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 32)->nullable();
            $table->unsignedSmallInteger('delivery_estimate_min_days')->nullable();
            $table->unsignedSmallInteger('delivery_estimate_max_days')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_currency_id')->constrained('currencies')->cascadeOnDelete();
            $table->foreignId('to_currency_id')->constrained('currencies')->cascadeOnDelete();
            $table->decimal('rate', 18, 8);
            $table->string('source', 32)->default('manual');
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
            $table->unique(['from_currency_id', 'to_currency_id']);
        });

        Schema::create('product_country_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->foreignId('currency_id')->constrained('currencies')->restrictOnDelete();
            $table->decimal('regular_price', 12, 2);
            $table->decimal('sale_price', 12, 2)->nullable();
            $table->timestamp('sale_starts_at')->nullable();
            $table->timestamp('sale_ends_at')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'country_id']);
        });

        Schema::create('product_country_availability', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            $table->unique(['product_id', 'country_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_country_availability');
        Schema::dropIfExists('product_country_prices');
        Schema::dropIfExists('exchange_rates');
        Schema::dropIfExists('countries');
        Schema::dropIfExists('currencies');
    }
};
