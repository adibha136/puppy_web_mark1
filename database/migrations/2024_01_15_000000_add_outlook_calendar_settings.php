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
        // Add Outlook Calendar settings to global_settings table
        if (!Schema::hasColumn('global_settings', 'outlook_calendar_status')) {
            Schema::table('global_settings', function (Blueprint $table) {
                $table->enum('outlook_calendar_status', ['active', 'inactive'])->default('inactive');
                $table->text('outlook_client_id')->nullable();
                $table->text('outlook_client_secret')->nullable();
                $table->text('outlook_tenant_id')->nullable();
            });
        }

        // Add Outlook Calendar verification status to companies table
        if (!Schema::hasColumn('companies', 'outlook_calendar_verification_status')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->enum('outlook_calendar_verification_status', ['verified', 'non_verified'])->default('non_verified');
                $table->text('outlook_access_token')->nullable();
                $table->text('outlook_refresh_token')->nullable();
                $table->timestamp('outlook_token_expires_at')->nullable();
                $table->string('outlook_calendar_id')->nullable();
            });
        }

        // Create outlook_calendar_modules table
        if (!Schema::hasTable('outlook_calendar_modules')) {
            Schema::create('outlook_calendar_modules', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('company_id')->nullable();
                $table->boolean('lead_status')->default(0);
                $table->boolean('leave_status')->default(0);
                $table->boolean('invoice_status')->default(0);
                $table->boolean('contract_status')->default(0);
                $table->boolean('task_status')->default(0);
                $table->boolean('event_status')->default(0);
                $table->boolean('holiday_status')->default(0);
                $table->timestamps();

                $table->index('company_id');
                $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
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
        Schema::dropIfExists('outlook_calendar_modules');
        
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'outlook_calendar_verification_status',
                'outlook_access_token',
                'outlook_refresh_token',
                'outlook_token_expires_at',
                'outlook_calendar_id'
            ]);
        });

        Schema::table('global_settings', function (Blueprint $table) {
            $table->dropColumn([
                'outlook_calendar_status',
                'outlook_client_id',
                'outlook_client_secret',
                'outlook_tenant_id'
            ]);
        });
    }
};