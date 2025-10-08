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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('bale_chat_id')->unique()->nullable();
            $table->string('username')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('phone_number', 20)->unique()->nullable();
            $table->string('national_code', 10)->nullable();
            $table->string('city', 100)->nullable();
            $table->enum('role', ['super_admin', 'admin', 'user'])->default('user');
            $table->boolean('event_access_granted')->default(false);
            $table->timestamp('attended_at')->nullable();
            $table->unsignedBigInteger('attend_verified_by')->nullable();
            $table->timestamps();
            
            $table->foreign('attend_verified_by')->references('id')->on('users');
            $table->index(['phone_number', 'bale_chat_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
