<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up()
    {
        try {
            if (Schema::hasTable('calendar_event_attendees')) {
                if ($this->hasForeignKey('calendar_event_attendees', 'calendar_event_attendees_event_id_foreign')) {
                    Schema::table('calendar_event_attendees', function (Blueprint $table) {
                        $table->dropForeign('calendar_event_attendees_event_id_foreign');
                    });
                }

                if ($this->hasForeignKey('calendar_event_attendees', 'calendar_event_attendees_user_id_foreign')) {
                    Schema::table('calendar_event_attendees', function (Blueprint $table) {
                        $table->dropForeign('calendar_event_attendees_user_id_foreign');
                    });
                }

                if (Schema::hasColumn('calendar_event_attendees', 'user_id')) {
                    DB::statement('ALTER TABLE calendar_event_attendees MODIFY user_id INT UNSIGNED');
                }

                Schema::table('calendar_event_attendees', function (Blueprint $table) {
                    $table->foreign('event_id')
                        ->references('id')
                        ->on('calendar_events')
                        ->onDelete('cascade');
                    $table->foreign('user_id')
                        ->references('id')
                        ->on('users')
                        ->onDelete('cascade');
                });
            }

            if (Schema::hasTable('calendar_events')) {
                if (Schema::hasColumn('calendar_events', 'calendar_id')) {
                    if ($this->hasForeignKey('calendar_events', 'calendar_events_calendar_id_foreign')) {
                        Schema::table('calendar_events', function (Blueprint $table) {
                            $table->dropForeign('calendar_events_calendar_id_foreign');
                        });
                    }

                    DB::statement('ALTER TABLE calendar_events MODIFY calendar_id BIGINT UNSIGNED');

                    Schema::table('calendar_events', function (Blueprint $table) {
                        $table->foreign('calendar_id')
                            ->references('id')
                            ->on('calendars')
                            ->onDelete('cascade');
                    });
                }

                if (Schema::hasColumn('calendar_events', 'user_id')) {
                    if ($this->hasForeignKey('calendar_events', 'calendar_events_user_id_foreign')) {
                        Schema::table('calendar_events', function (Blueprint $table) {
                            $table->dropForeign('calendar_events_user_id_foreign');
                        });
                    }

                    DB::statement('ALTER TABLE calendar_events MODIFY user_id INT UNSIGNED');

                    Schema::table('calendar_events', function (Blueprint $table) {
                        $table->foreign('user_id')
                            ->references('id')
                            ->on('users')
                            ->onDelete('cascade');
                    });
                }

                if (Schema::hasColumn('calendar_events', 'created_by')) {
                    if ($this->hasForeignKey('calendar_events', 'calendar_events_created_by_foreign')) {
                        Schema::table('calendar_events', function (Blueprint $table) {
                            $table->dropForeign('calendar_events_created_by_foreign');
                        });
                    }

                    DB::statement('ALTER TABLE calendar_events MODIFY created_by INT UNSIGNED NULLABLE');

                    Schema::table('calendar_events', function (Blueprint $table) {
                        $table->foreign('created_by')
                            ->references('id')
                            ->on('users')
                            ->onDelete('set null');
                    });
                }

                if (Schema::hasColumn('calendar_events', 'updated_by')) {
                    if ($this->hasForeignKey('calendar_events', 'calendar_events_updated_by_foreign')) {
                        Schema::table('calendar_events', function (Blueprint $table) {
                            $table->dropForeign('calendar_events_updated_by_foreign');
                        });
                    }

                    DB::statement('ALTER TABLE calendar_events MODIFY updated_by INT UNSIGNED NULLABLE');

                    Schema::table('calendar_events', function (Blueprint $table) {
                        $table->foreign('updated_by')
                            ->references('id')
                            ->on('users')
                            ->onDelete('set null');
                    });
                }
            }
        } catch (\Exception $e) {
            \Log::error('Error fixing calendar tables data types: ' . $e->getMessage());
        }
    }

    public function down()
    {
        // Rollback is complex due to data type changes, omitted for safety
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
