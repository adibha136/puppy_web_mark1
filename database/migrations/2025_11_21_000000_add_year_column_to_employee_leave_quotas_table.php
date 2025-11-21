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
        Schema::table('employee_leave_quotas', function (Blueprint $table) {
            $table->integer('year')->after('no_of_leaves')->default(now()->year);
        });

        // Populate existing records with the current year
        \Illuminate\Support\Facades\DB::table('employee_leave_quotas')->update([
            'year' => now()->year
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('employee_leave_quotas', function (Blueprint $table) {
            $table->dropColumn('year');
        });
    }
};