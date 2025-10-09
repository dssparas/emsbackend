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
        Schema::create('custom_categories', function (Blueprint $table) {
            $table->id('custom_category_id');
            $table->unsignedBigInteger('user_id');
            $table->string('category_name', 50);
            $table->timestamps();

            $table->foreign('user_id')->references('user_id')->on('expense_user')->onDelete('cascade');
            $table->unique(['user_id', 'category_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_categories');
    }
};
