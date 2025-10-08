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
        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('group_id')->unique();
            $table->string('group_title')->nullable();
            $table->enum('group_type', ['group', 'supergroup', 'channel'])->nullable();
            $table->string('invite_link', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index('group_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
