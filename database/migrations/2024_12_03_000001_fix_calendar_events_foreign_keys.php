<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up()
    {
        try {
            if (Schema::hasTable('calendar_events')) {
                if (Schema::hasColumn('calendar_events', 'project_id')) {
                    if ($this->hasForeignKey('calendar_events', 'calendar_events_project_id_foreign')) {
                        Schema::table('calendar_events', function (Blueprint $table) {
                            $table->dropForeign('calendar_events_project_id_foreign');
                        });
                    }

                    DB::statement('ALTER TABLE calendar_events MODIFY project_id INT UNSIGNED NULLABLE');

                    Schema::table('calendar_events', function (Blueprint $table) {
                        $table->foreign('project_id')
                            ->references('id')
                            ->on('projects')
                            ->onDelete('set null');
                    });
                }

                if (Schema::hasColumn('calendar_events', 'task_id')) {
                    if ($this->hasForeignKey('calendar_events', 'calendar_events_task_id_foreign')) {
                        Schema::table('calendar_events', function (Blueprint $table) {
                            $table->dropForeign('calendar_events_task_id_foreign');
                        });
                    }

                    DB::statement('ALTER TABLE calendar_events MODIFY task_id INT UNSIGNED NULLABLE');

                    Schema::table('calendar_events', function (Blueprint $table) {
                        $table->foreign('task_id')
                            ->references('id')
                            ->on('tasks')
                            ->onDelete('set null');
                    });
                }
            }
        } catch (\Exception $e) {
            \Log::error('Error fixing calendar_events foreign keys: ' . $e->getMessage());
        }
    }

    public function down()
    {
        try {
            if (Schema::hasTable('calendar_events')) {
                if ($this->hasForeignKey('calendar_events', 'calendar_events_project_id_foreign')) {
                    Schema::table('calendar_events', function (Blueprint $table) {
                        $table->dropForeign('calendar_events_project_id_foreign');
                    });
                }

                if ($this->hasForeignKey('calendar_events', 'calendar_events_task_id_foreign')) {
                    Schema::table('calendar_events', function (Blueprint $table) {
                        $table->dropForeign('calendar_events_task_id_foreign');
                    });
                }
            }
        } catch (\Exception $e) {
            \Log::error('Error reversing calendar_events foreign key fix: ' . $e->getMessage());
        }
    }

    private function hasForeignKey($table, $foreignKey)
    {
        $database = config('database.connections.' . config('database.default') . '.database');

        $result = DB::select(
            "SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?",
            [$database, $table, $foreignKey]
        );

        return !empty($result);
    }
};
