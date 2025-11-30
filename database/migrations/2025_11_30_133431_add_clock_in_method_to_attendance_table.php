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
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('clock_in_method')->nullable()->after('working_from')->comment('Method used for clock-in: web, mobile, desktop, qr_scan');
            $table->string('clock_out_method')->nullable()->after('clock_in_method')->comment('Method used for clock-out');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['clock_in_method', 'clock_out_method']);
        });
    }
};
