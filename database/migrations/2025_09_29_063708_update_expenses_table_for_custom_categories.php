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
        Schema::table('expense', function (Blueprint $table) {
            $table->unsignedBigInteger('custom_category_id')->nullable()->after('category_id');
            $table->enum('category_type', ['predefined', 'custom'])->default('predefined')->after('custom_category_id');

            $table->foreign('custom_category_id')->references('custom_category_id')->on('custom_categories')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expense', function (Blueprint $table) {
            $table->dropForeign(['custom_category_id']);
            $table->dropColumn(['custom_category_id', 'category_type']);
        });
    }
};
