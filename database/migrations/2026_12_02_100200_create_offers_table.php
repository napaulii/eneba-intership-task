<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            // Money is stored as integer cents to avoid floating point errors.
            $table->unsignedInteger('price_cents');
            // Set only when the offer is discounted; used for "deals".
            $table->unsignedInteger('original_price_cents')->nullable();
            $table->timestamps();

            // A seller can only have one offer per product.
            $table->unique(['product_id', 'seller_id']);
            $table->index('price_cents');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offers');
    }
};
