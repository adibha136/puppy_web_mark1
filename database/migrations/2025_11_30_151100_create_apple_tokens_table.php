<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('apple_tokens')) {
            Schema::create('apple_tokens', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique()->index();
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->text('access_token');
                $table->text('refresh_token')->nullable();
                $table->dateTime('expires_at')->nullable();
                $table->string('apple_id')->nullable();
                $table->string('email')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('apple_tokens');
    }
};
