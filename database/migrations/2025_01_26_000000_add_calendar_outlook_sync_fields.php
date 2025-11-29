<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('calendars')) {
            Schema::create('calendars', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('color')->default('#007BFF');
                $table->boolean('is_public')->default(false);
                $table->boolean('is_default')->default(false);
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->string('outlook_calendar_id')->nullable();
                $table->boolean('is_synced_to_outlook')->default(false);
                $table->timestamp('last_synced_at')->nullable();
                $table->string('google_calendar_id')->nullable();
                $table->boolean('is_synced_to_google')->default(false);
                $table->timestamp('last_google_synced_at')->nullable();
                $table->string('external_calendar_type')->nullable();
                $table->string('sync_status')->default('pending');
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
                $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

                $table->index('company_id');
                $table->index('user_id');
                $table->index('is_synced_to_outlook');
            });
        }

        if (!Schema::hasTable('calendar_events')) {
            Schema::create('calendar_events', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('description')->nullable();
                $table->dateTime('start_date');
                $table->dateTime('end_date');
                $table->time('start_time')->default('00:00:00');
                $table->time('end_time')->default('23:59:59');
                $table->string('location')->nullable();
                $table->string('color')->default('#007BFF');
                $table->string('status')->default('active');
                $table->boolean('is_all_day')->default(false);
                $table->boolean('is_recurring')->default(false);
                $table->string('recurrence_pattern')->nullable();
                $table->date('recurrence_end_date')->nullable();
                $table->string('event_type')->default('reminder');
                $table->integer('reminder_before')->default(15);
                $table->string('reminder_unit')->default('minutes');
                $table->unsignedBigInteger('calendar_id');
                $table->unsignedBigInteger('project_id')->nullable();
                $table->unsignedBigInteger('task_id')->nullable();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->string('outlook_event_id')->nullable();
                $table->boolean('is_synced_to_outlook')->default(false);
                $table->timestamp('last_synced_at')->nullable();
                $table->string('sync_status')->default('pending');
                $table->string('google_event_id')->nullable();
                $table->boolean('is_synced_to_google')->default(false);
                $table->timestamp('last_google_synced_at')->nullable();
                $table->string('external_event_id')->nullable();
                $table->text('sync_error_message')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('calendar_id')->references('id')->on('calendars')->onDelete('cascade');
                $table->foreign('project_id')->references('id')->on('projects')->onDelete('set null');
                $table->foreign('task_id')->references('id')->on('tasks')->onDelete('set null');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
                $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

                $table->index('calendar_id');
                $table->index('start_date');
                $table->index('user_id');
                $table->index('is_synced_to_outlook');
                $table->index('sync_status');
            });
        }

        if (!Schema::hasTable('calendar_event_attendees')) {
            Schema::create('calendar_event_attendees', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('event_id');
                $table->unsignedBigInteger('user_id');
                $table->string('status')->default('pending');
                $table->boolean('reminder_sent')->default(false);
                $table->timestamps();

                $table->foreign('event_id')->references('id')->on('calendar_events')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

                $table->unique(['event_id', 'user_id']);
                $table->index('status');
            });
        }

        if (Schema::hasTable('global_settings') && !Schema::hasColumn('global_settings', 'outlook_calendar_status')) {
            Schema::table('global_settings', function (Blueprint $table) {
                $table->enum('outlook_calendar_status', ['active', 'inactive'])->default('inactive')->after('id');
                $table->text('outlook_client_id')->nullable();
                $table->text('outlook_client_secret')->nullable();
                $table->text('outlook_tenant_id')->nullable();
            });
        }

        if (Schema::hasTable('companies') && !Schema::hasColumn('companies', 'outlook_calendar_verification_status')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->enum('outlook_calendar_verification_status', ['verified', 'non_verified'])->default('non_verified');
                $table->text('outlook_access_token')->nullable();
                $table->text('outlook_refresh_token')->nullable();
                $table->timestamp('outlook_token_expires_at')->nullable();
                $table->string('outlook_calendar_id')->nullable();
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'outlook_calendar_status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('outlook_calendar_status')->default(true);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('calendar_event_attendees');
        Schema::dropIfExists('calendar_events');
        Schema::dropIfExists('calendars');

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'outlook_calendar_status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('outlook_calendar_status');
            });
        }

        if (Schema::hasTable('companies') && Schema::hasColumn('companies', 'outlook_calendar_verification_status')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn([
                    'outlook_calendar_verification_status',
                    'outlook_access_token',
                    'outlook_refresh_token',
                    'outlook_token_expires_at',
                    'outlook_calendar_id'
                ]);
            });
        }

        if (Schema::hasTable('global_settings') && Schema::hasColumn('global_settings', 'outlook_calendar_status')) {
            Schema::table('global_settings', function (Blueprint $table) {
                $table->dropColumn([
                    'outlook_calendar_status',
                    'outlook_client_id',
                    'outlook_client_secret',
                    'outlook_tenant_id'
                ]);
            });
        }
    }
};
