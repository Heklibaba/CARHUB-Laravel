<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
        });
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->timestamps();
        });
        Schema::create('car_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->unique(['brand_id', 'name']);
            $table->timestamps();
        });
        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('model_id')->constrained('car_models')->restrictOnDelete();
            $table->unsignedSmallInteger('production_year');
            $table->string('trim_name', 100);
            $table->unsignedSmallInteger('base_horsepower');
            $table->unsignedSmallInteger('base_weight_kg');
            $table->string('body_type', 30);
            $table->string('fuel', 30);
            $table->string('transmission', 30);
            $table->string('image_path')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
        });
        Schema::create('garage_cars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('car_id')->constrained()->restrictOnDelete();
            $table->string('custom_name', 100);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('tuning_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->timestamps();
        });
        Schema::create('tuning_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('tuning_categories')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('manufacturer', 100)->nullable();
            $table->unsignedInteger('reference_price_huf');
            $table->string('product_url', 1000)->nullable();
            $table->smallInteger('power_delta_hp')->default(0);
            $table->smallInteger('weight_delta_kg')->default(0);
            $table->unsignedTinyInteger('style_points')->default(0);
            $table->string('level', 20)->default('street');
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
        });
        Schema::create('part_compatibilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tuning_part_id')->constrained()->cascadeOnDelete();
            $table->text('fitment_notes')->nullable();
            $table->unique(['car_id', 'tuning_part_id']);
        });
        Schema::create('garage_car_tuning_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('garage_car_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tuning_part_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['garage_car_id', 'tuning_part_id']);
        });
        Schema::create('configurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('garage_car_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('level', 20)->default('stock');
            $table->string('color_code', 7)->default('#256f82');
            $table->string('wheel_notes', 120)->nullable();
            $table->string('spoiler_notes', 120)->nullable();
            $table->string('bodykit_notes', 120)->nullable();
            $table->string('calculation_version', 20)->default('edu-v1');
            $table->timestamps();
        });
        Schema::create('configuration_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('configuration_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tuning_part_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unique(['configuration_id', 'tuning_part_id']);
        });
        Schema::create('build_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('garage_car_tuning_part_id')->constrained()->cascadeOnDelete();
            $table->string('step_type', 20);
            $table->date('event_date');
            $table->unsignedInteger('cost_huf')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('garage_car_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('garage_car_id')->constrained()->cascadeOnDelete();
            $table->string('image_path');
            $table->string('caption', 160)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['garage_car_images', 'build_steps', 'configuration_parts', 'configurations', 'garage_car_tuning_parts', 'part_compatibilities', 'tuning_parts', 'tuning_categories', 'garage_cars', 'cars', 'car_models', 'brands'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};
