<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('expense_user', function (Blueprint $table) {
            $table->timestamp('converted_to_family_at')->nullable();
            $table->boolean('is_solo_user')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expense_user', function (Blueprint $table) {
            $table->dropColumn(['converted_to_family_at','is_solo_user']);
        });
    }
};
