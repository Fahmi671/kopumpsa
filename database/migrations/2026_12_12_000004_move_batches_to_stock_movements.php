<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A batch is now the product and batch number on its stock movements.
 * expiry_records only holds the dates that staff add, linked to the batch's first Stock In.
 * The old expiry records are removed on purpose, so this cannot be rolled back.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable()->after('movement_id');
            $table->string('batch_number')->nullable()->after('product_id');
        });

        foreach (DB::table('expiry_records')->get() as $batch) {
            DB::table('stock_movements')->where('expiry_id', $batch->expiry_id)->update([
                'product_id' => $batch->product_id,
                'batch_number' => $batch->batch_number,
            ]);
        }

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropForeign(['expiry_id']);
            $table->dropColumn('expiry_id');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable(false)->change();
            $table->string('batch_number')->nullable(false)->change();
            $table->foreign('product_id')->references('product_id')->on('products');
            $table->index(['product_id', 'batch_number']);
        });

        Schema::drop('expiry_records');

        Schema::create('expiry_records', function (Blueprint $table) {
            $table->id('expiry_id');
            $table->foreignId('movement_id')->unique()->constrained('stock_movements', 'movement_id')->cascadeOnDelete();
            $table->date('expiry_date')->index();
            $table->timestamps();
        });
    }
};
