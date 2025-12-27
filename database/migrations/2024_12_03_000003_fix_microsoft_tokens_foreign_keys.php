<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up()
    {
        try {
            if (Schema::hasTable('microsoft_tokens')) {
                if ($this->hasForeignKey('microsoft_tokens', 'microsoft_tokens_user_id_foreign')) {
                    Schema::table('microsoft_tokens', function (Blueprint $table) {
                        $table->dropForeign('microsoft_tokens_user_id_foreign');
                    });
                }

                if (Schema::hasColumn('microsoft_tokens', 'user_id')) {
                    DB::statement('ALTER TABLE microsoft_tokens MODIFY user_id INT UNSIGNED');

                    Schema::table('microsoft_tokens', function (Blueprint $table) {
                        $table->foreign('user_id')
                            ->references('id')
                            ->on('users')
                            ->onDelete('cascade');
                    });
                }
            }
        } catch (\Exception $e) {
            \Log::error('Error fixing microsoft_tokens foreign keys: ' . $e->getMessage());
        }
    }

    public function down()
    {
        try {
            if (Schema::hasTable('microsoft_tokens')) {
                if ($this->hasForeignKey('microsoft_tokens', 'microsoft_tokens_user_id_foreign')) {
                    Schema::table('microsoft_tokens', function (Blueprint $table) {
                        $table->dropForeign('microsoft_tokens_user_id_foreign');
                    });
                }
            }
        } catch (\Exception $e) {
            \Log::error('Error reversing microsoft_tokens foreign key fix: ' . $e->getMessage());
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
