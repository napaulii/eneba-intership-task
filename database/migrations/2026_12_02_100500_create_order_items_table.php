<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // restrictOnDelete: purchase history must survive offer/key removal attempts.
            $table->foreignId('offer_id')->constrained()->restrictOnDelete();
            // UNIQUE guarantees at the database level that one key can never be sold twice.
            $table->foreignId('digital_key_id')->unique()->constrained()->restrictOnDelete();
            // Price actually paid, copied from the offer at purchase time.
            $table->unsignedInteger('price_cents');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
