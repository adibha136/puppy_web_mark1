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
        Schema::table('project_milestones', function (Blueprint $table) {
            if (!Schema::hasColumn('project_milestones', 'title')) {
                $table->string('title')->nullable()->after('id');
            }
            if (!Schema::hasColumn('project_milestones', 'description')) {
                $table->text('description')->nullable()->after('title');
            }
            if (!Schema::hasColumn('project_milestones', 'deadline')) {
                $table->date('deadline')->nullable()->after('description');
            }
            if (!Schema::hasColumn('project_milestones', 'completed_on')) {
                $table->timestamp('completed_on')->nullable()->after('deadline');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('project_milestones', function (Blueprint $table) {
            $table->dropColumn(['title', 'description', 'deadline', 'completed_on']);
        });
    }
};
