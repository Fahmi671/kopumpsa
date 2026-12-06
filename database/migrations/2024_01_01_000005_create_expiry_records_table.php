<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expiry_records', function (Blueprint $table) {
            $table->id('expiry_id');
            $table->foreignId('product_id')->constrained('products', 'product_id');
            $table->string('batch_number');
            $table->unsignedInteger('quantity');
            $table->date('expiry_date')->index();
            $table->unique(['product_id', 'batch_number']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expiry_records');
    }
};
