<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Add Outlook Calendar status to users table
        if (!Schema::hasColumn('users', 'outlook_calendar_status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('outlook_calendar_status')->default(true);
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('outlook_calendar_status');
        });
    }
};