<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id('movement_id');
            $table->foreignId('expiry_id')->constrained('expiry_records', 'expiry_id');
            $table->foreignId('user_id')->constrained('users', 'user_id');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers', 'supplier_id');
            $table->enum('movement_type', ['Stock In', 'Stock Out']);
            $table->unsignedInteger('quantity');
            $table->date('movement_date')->index();
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
