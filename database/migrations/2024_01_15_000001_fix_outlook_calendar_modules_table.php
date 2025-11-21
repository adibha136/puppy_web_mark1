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
        // Drop the table if it exists (in case it was partially created)
        Schema::dropIfExists('outlook_calendar_modules');
        
        // Create outlook_calendar_modules table with proper foreign key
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

            // Add foreign key constraint directly
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('outlook_calendar_modules');
    }
};
