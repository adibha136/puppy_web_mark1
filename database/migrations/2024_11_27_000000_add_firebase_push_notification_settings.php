<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('push_notification_settings', function (Blueprint $table) {
            $table->enum('firebase_push_status', ['active', 'inactive'])->default('inactive');
            $table->longText('firebase_credentials')->nullable();
            $table->string('firebase_project_id')->nullable();
            $table->longText('firebase_server_key')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('push_notification_settings', function (Blueprint $table) {
            $table->dropColumn(['firebase_push_status', 'firebase_credentials', 'firebase_project_id', 'firebase_server_key']);
        });
    }
};
