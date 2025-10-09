<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_user', function (Blueprint $table) {
            $table->id();
            
            // Add the head_user_id column and foreign key constraint
            $table->unsignedBigInteger('head_user_id');
            $table->foreign('head_user_id')->references('user_id')->on('expense_user');

            // Add the member_user_id column and foreign key constraint
            $table->unsignedBigInteger('member_user_id');
            $table->foreign('member_user_id')->references('user_id')->on('expense_user');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('family_user');
    }
};
