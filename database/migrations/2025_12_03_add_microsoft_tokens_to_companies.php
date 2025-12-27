<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    
    public function up()
    {
        if (Schema::hasTable('companies')) {
            Schema::table('companies', function (Blueprint $table) {
                if (!Schema::hasColumn('companies', 'outlook_access_token')) {
                    $table->longText('outlook_access_token')->nullable()->after('id');
                }
                if (!Schema::hasColumn('companies', 'outlook_refresh_token')) {
                    $table->longText('outlook_refresh_token')->nullable()->after('outlook_access_token');
                }
                if (!Schema::hasColumn('companies', 'outlook_token_expires_at')) {
                    $table->dateTime('outlook_token_expires_at')->nullable()->after('outlook_refresh_token');
                }
            });
        }
    }
    
    public function down()
    {
        if (Schema::hasTable('companies')) {
            Schema::table('companies', function (Blueprint $table) {
                if (Schema::hasColumn('companies', 'outlook_access_token')) {
                    $table->dropColumn('outlook_access_token');
                }
                if (Schema::hasColumn('companies', 'outlook_refresh_token')) {
                    $table->dropColumn('outlook_refresh_token');
                }
                if (Schema::hasColumn('companies', 'outlook_token_expires_at')) {
                    $table->dropColumn('outlook_token_expires_at');
                }
            });
        }
    }
};
