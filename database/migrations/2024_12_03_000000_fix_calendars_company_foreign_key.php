<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up()
    {
        try {
            if (Schema::hasTable('calendars')) {
                if (!Schema::hasColumn('calendars', 'company_id')) {
                    Schema::table('calendars', function (Blueprint $table) {
                        $table->unsignedBigInteger('company_id')->nullable()->after('id');
                    });

                    DB::table('calendars')->update(['company_id' => 1]);
                }

                if (!$this->hasForeignKey('calendars', 'calendars_company_id_foreign')) {
                    Schema::table('calendars', function (Blueprint $table) {
                        $table->foreign('company_id')
                            ->references('id')
                            ->on('companies')
                            ->onDelete('cascade')
                            ->onUpdate('cascade');
                    });
                }
            }
        } catch (\Exception $e) {
            \Log::error('Error fixing calendars foreign key: ' . $e->getMessage());
        }
    }

    public function down()
    {
        try {
            if (Schema::hasTable('calendars')) {
                if ($this->hasForeignKey('calendars', 'calendars_company_id_foreign')) {
                    Schema::table('calendars', function (Blueprint $table) {
                        $table->dropForeign('calendars_company_id_foreign');
                    });
                }

                if (Schema::hasColumn('calendars', 'company_id')) {
                    Schema::table('calendars', function (Blueprint $table) {
                        $table->dropColumn('company_id');
                    });
                }
            }
        } catch (\Exception $e) {
            \Log::error('Error reversing calendars foreign key fix: ' . $e->getMessage());
        }
    }

    private function hasForeignKey($table, $foreignKey)
    {
        $database = config('database.connections.' . config('database.default') . '.database');

        $result = DB::select(
            "SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
            WHERE TABLE_NAME = ? AND COLUMN_NAME = 'company_id' AND CONSTRAINT_NAME = ? AND TABLE_SCHEMA = ?",
            [$table, $foreignKey, $database]
        );

        return !empty($result);
    }
};
