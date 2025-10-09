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
        Schema::create('expense', function (Blueprint $table) {
            $table->id('expense_id');

            // Foreign key for the 'Family Head'
            $table->unsignedBigInteger('head_user_id');
            $table->foreign('head_user_id')->references('user_id')->on('expense_user');

            // Foreign key for the 'Family Member' who created the expense
            $table->unsignedBigInteger('member_user_id');
            $table->foreign('member_user_id')->references('user_id')->on('expense_user');

            // Foreign key for the category
            $table->unsignedBigInteger('category_id');
            $table->foreign('category_id')->references('category_id')->on('expense_categories');

            $table->decimal('amount', 10, 2);
            $table->text('description')->nullable();
            $table->date('expense_date');
            $table->string('payment_method', 50);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expense');
    }
};
