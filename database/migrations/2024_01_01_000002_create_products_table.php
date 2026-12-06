<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id('product_id');
            $table->foreignId('category_id')->constrained('categories', 'category_id');
            $table->string('product_code')->unique();
            $table->string('product_name');
            $table->decimal('selling_price', 8, 2);
            $table->string('unit');
            $table->string('description')->nullable();
            $table->boolean('is_available')->default(true);
            $table->unsignedInteger('minimum_stock_level');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
