<?php

use App\Models\Car;
use App\Models\TuningPart;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cars', function (Blueprint $table): void {
            $table->unsignedSmallInteger('base_horsepower')->nullable()->change();
            $table->unsignedSmallInteger('base_weight_kg')->nullable()->change();
            $table->unsignedInteger('epa_id')->nullable()->unique();
            $table->decimal('engine_liters', 3, 1)->nullable();
            $table->unsignedTinyInteger('cylinders')->nullable();
            $table->string('drive_type', 40)->nullable();
            $table->unsignedSmallInteger('epa_combined_mpg')->nullable();
            $table->string('specification_source_url', 1000)->nullable();
        });
        Schema::table('tuning_parts', function (Blueprint $table): void {
            $table->unsignedInteger('reference_price_huf')->nullable()->change();
            $table->smallInteger('power_delta_hp')->nullable()->change();
            $table->smallInteger('weight_delta_kg')->nullable()->change();
            $table->string('part_number', 80)->nullable();
            $table->unique(['manufacturer', 'part_number']);
        });
    }

    public function down(): void
    {
        if (Car::whereNull('base_horsepower')->orWhereNull('base_weight_kg')->exists()
            || TuningPart::whereNull('reference_price_huf')->orWhereNull('power_delta_hp')->orWhereNull('weight_delta_kg')->exists()) {
            throw new RuntimeException('A hiányos katalógusadatokat a visszaállítás előtt ki kell menteni.');
        }

        Schema::table('cars', function (Blueprint $table): void {
            $table->dropUnique(['epa_id']);
            $table->dropColumn(['epa_id', 'engine_liters', 'cylinders', 'drive_type', 'epa_combined_mpg', 'specification_source_url']);
            $table->unsignedSmallInteger('base_horsepower')->nullable(false)->change();
            $table->unsignedSmallInteger('base_weight_kg')->nullable(false)->change();
        });
        Schema::table('tuning_parts', function (Blueprint $table): void {
            $table->dropUnique(['manufacturer', 'part_number']);
            $table->dropColumn('part_number');
            $table->unsignedInteger('reference_price_huf')->nullable(false)->change();
            $table->smallInteger('power_delta_hp')->default(0)->nullable(false)->change();
            $table->smallInteger('weight_delta_kg')->default(0)->nullable(false)->change();
        });
    }
};
