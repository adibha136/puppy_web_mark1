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
        Schema::create('project_geolocations', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('company_id')->unsigned()->nullable();
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade')->onUpdate('cascade');
            $table->string('location_name');
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('added_by')->nullable()->index('project_geolocations_added_by_foreign');
            $table->unsignedInteger('last_updated_by')->nullable()->index('project_geolocations_last_updated_by_foreign');
            $table->foreign(['added_by'])->references(['id'])->on('users')->onUpdate('CASCADE')->onDelete('SET NULL');
            $table->foreign(['last_updated_by'])->references(['id'])->on('users')->onUpdate('CASCADE')->onDelete('SET NULL');
            $table->timestamps();
        });

        // Add geolocation_id column to projects table
        Schema::table('projects', function (Blueprint $table) {
            $table->unsignedInteger('geolocation_id')->nullable()->index('projects_geolocation_id_foreign');
            $table->foreign(['geolocation_id'])->references(['id'])->on('project_geolocations')->onUpdate('CASCADE')->onDelete('SET NULL');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropForeign(['geolocation_id']);
            $table->dropColumn('geolocation_id');
        });

        Schema::dropIfExists('project_geolocations');
    }
};