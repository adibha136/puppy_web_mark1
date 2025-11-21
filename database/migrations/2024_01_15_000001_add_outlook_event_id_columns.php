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
        // Add outlook_event_id to events table
        if (Schema::hasTable('events') && !Schema::hasColumn('events', 'outlook_event_id')) {
            Schema::table('events', function (Blueprint $table) {
                $table->string('outlook_event_id')->nullable();
            });
        }

        // Add outlook_event_id to tasks table
        if (Schema::hasTable('tasks') && !Schema::hasColumn('tasks', 'outlook_event_id')) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->string('outlook_event_id')->nullable();
            });
        }

        // Add outlook_event_id to leaves table
        if (Schema::hasTable('leaves') && !Schema::hasColumn('leaves', 'outlook_event_id')) {
            Schema::table('leaves', function (Blueprint $table) {
                $table->string('outlook_event_id')->nullable();
            });
        }

        // Add outlook_event_id to holidays table
        if (Schema::hasTable('holidays') && !Schema::hasColumn('holidays', 'outlook_event_id')) {
            Schema::table('holidays', function (Blueprint $table) {
                $table->string('outlook_event_id')->nullable();
            });
        }

        // Add outlook_event_id to contracts table
        if (Schema::hasTable('contracts') && !Schema::hasColumn('contracts', 'outlook_event_id')) {
            Schema::table('contracts', function (Blueprint $table) {
                $table->string('outlook_event_id')->nullable();
            });
        }

        // Add outlook_event_id to invoices table
        if (Schema::hasTable('invoices') && !Schema::hasColumn('invoices', 'outlook_event_id')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->string('outlook_event_id')->nullable();
            });
        }

        // Add outlook_event_id to lead_follow_up table
        if (Schema::hasTable('lead_follow_up') && !Schema::hasColumn('lead_follow_up', 'outlook_event_id')) {
            Schema::table('lead_follow_up', function (Blueprint $table) {
                $table->string('outlook_event_id')->nullable();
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
        $tables = ['events', 'tasks', 'leaves', 'holidays', 'contracts', 'invoices', 'lead_follow_up'];
        
        foreach ($tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'outlook_event_id')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->dropColumn('outlook_event_id');
                });
            }
        }
    }
};