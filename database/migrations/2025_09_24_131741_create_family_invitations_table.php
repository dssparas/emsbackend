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
        Schema::create('family_invitations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('head_user_id');
            $table->string('email')->unique();
            $table->string('user_name');
            $table->string('token')->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->unsignedBigInteger('accepted_user_id')->nullable();
            $table->unsignedBigInteger('invited_role_id');
            $table->string('relation')->nullable();
            $table->string('mobile', 15)->unique();
            $table->decimal('monthly_budget_limit', 10, 2)->nullable();
            $table->string('profile_picture')->nullable();
            $table->timestamps();

            $table->foreign('head_user_id')->references('user_id')->on('expense_user')->onDelete('cascade');
            $table->foreign('accepted_user_id')->references('user_id')->on('expense_user')->onDelete('set null');
            $table->foreign('invited_role_id')->references('role_id')->on('roles')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('family_invitations');
    }
};
