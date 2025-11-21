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
        Schema::table('social_auth_settings', function (Blueprint $table) {
            $table->string('microsoft_client_id')->nullable()->after('linkedin_status');
            $table->text('microsoft_secret_id')->nullable()->after('microsoft_client_id');
            $table->string('microsoft_tenant_id')->nullable()->after('microsoft_secret_id');
            $table->enum('microsoft_status', ['enable', 'disable'])->default('disable')->after('microsoft_tenant_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('social_auth_settings', function (Blueprint $table) {
            $table->dropColumn(['microsoft_client_id', 'microsoft_secret_id', 'microsoft_tenant_id', 'microsoft_status']);
        });
    }
};
