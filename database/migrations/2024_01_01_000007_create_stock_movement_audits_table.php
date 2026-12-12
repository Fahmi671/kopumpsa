<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Audit Trail: who recorded, edited or deleted a stock movement, when, and what changed.
        Schema::create('stock_movement_audits', function (Blueprint $table) {
            $table->id('audit_id');
            $table->foreignId('movement_id')->nullable()->constrained('stock_movements', 'movement_id')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users', 'user_id');
            $table->string('action');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movement_audits');
    }
};
