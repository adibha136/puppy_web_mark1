<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up()
    {
        $tokenTables = ['google_tokens', 'apple_tokens'];

        foreach ($tokenTables as $table) {
            try {
                if (Schema::hasTable($table)) {
                    $foreignKeyName = $table . '_user_id_foreign';

                    if ($this->hasForeignKey($table, $foreignKeyName)) {
                        Schema::table($table, function (Blueprint $t) use ($foreignKeyName) {
                            $t->dropForeign($foreignKeyName);
                        });
                    }

                    if (Schema::hasColumn($table, 'user_id')) {
                        DB::statement("ALTER TABLE $table MODIFY user_id INT UNSIGNED");

                        Schema::table($table, function (Blueprint $t) use ($table) {
                            $t->foreign('user_id')
                                ->references('id')
                                ->on('users')
                                ->onDelete('cascade');
                        });
                    }
                }
            } catch (\Exception $e) {
                \Log::error("Error fixing $table foreign keys: " . $e->getMessage());
            }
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
