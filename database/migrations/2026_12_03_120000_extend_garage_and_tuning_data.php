<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cars', function (Blueprint $table): void {
            $table->string('engine_type', 80)->nullable();
            $table->unsignedSmallInteger('base_torque_nm')->nullable();
        });
        Schema::table('garage_cars', function (Blueprint $table): void {
            $table->unsignedBigInteger('car_id')->nullable()->change();
            $table->string('manual_brand', 80)->nullable();
            $table->string('manual_model', 100)->nullable();
            $table->string('trim_name', 100)->nullable();
            $table->unsignedSmallInteger('production_year')->nullable();
            $table->string('engine_type', 80)->nullable();
            $table->string('fuel', 30)->nullable();
            $table->string('transmission', 30)->nullable();
            $table->unsignedSmallInteger('base_horsepower')->nullable();
            $table->unsignedSmallInteger('base_torque_nm')->nullable();
            $table->unsignedSmallInteger('base_weight_kg')->nullable();
            $table->string('color', 60)->nullable();
            $table->unsignedInteger('odometer_km')->nullable();
        });
        Schema::table('garage_car_images', function (Blueprint $table): void {
            $table->boolean('is_cover')->default(false);
        });
        Schema::table('tuning_parts', function (Blueprint $table): void {
            $table->smallInteger('torque_delta_nm')->nullable();
            $table->unsignedTinyInteger('handling_points')->default(0);
        });
    }

    public function down(): void
    {
        if (DB::table('garage_cars')->whereNull('car_id')->exists()) {
            throw new RuntimeException('A visszaállítás előtt mentsd ki a kézzel felvett autókat.');
        }
        Schema::table('tuning_parts', fn (Blueprint $table) => $table->dropColumn(['torque_delta_nm', 'handling_points']));
        Schema::table('garage_car_images', fn (Blueprint $table) => $table->dropColumn('is_cover'));
        Schema::table('garage_cars', function (Blueprint $table): void {
            $table->dropColumn(['manual_brand', 'manual_model', 'trim_name', 'production_year', 'engine_type', 'fuel', 'transmission', 'base_horsepower', 'base_torque_nm', 'base_weight_kg', 'color', 'odometer_km']);
            $table->unsignedBigInteger('car_id')->nullable(false)->change();
        });
        Schema::table('cars', fn (Blueprint $table) => $table->dropColumn(['engine_type', 'base_torque_nm']));
    }
};
