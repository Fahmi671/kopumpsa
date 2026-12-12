<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing databases already ran the original users migration.
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('staff')->change();
        });

        // The supplied SQL dump has a staff account incorrectly assigned admin.
        // Keep all other users, IDs, passwords and stock movement links intact.
        DB::table('users')
            ->where('username', 'staff')
            ->where('role', 'admin')
            ->update(['role' => 'staff']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('admin')->change();
        });

        // Do not grant admin privileges back to the corrected staff account.
    }
};
