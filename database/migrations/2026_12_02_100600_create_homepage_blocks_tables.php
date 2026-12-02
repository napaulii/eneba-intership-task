<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per homepage section, rendered in `position` order.
        Schema::create('homepage_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('type'); // 'banner' or 'product_list'
            $table->string('title')->nullable();
            $table->string('subtitle')->nullable();
            // Banner content (headline, call to action, image...) as JSON.
            $table->json('payload')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'position']);
        });

        // Curated products shown inside a 'product_list' block.
        Schema::create('homepage_block_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('homepage_block_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);

            $table->unique(['homepage_block_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homepage_block_product');
        Schema::dropIfExists('homepage_blocks');
    }
};
