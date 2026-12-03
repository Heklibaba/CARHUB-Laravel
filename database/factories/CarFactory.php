<?php

namespace Database\Factories;

use App\Models\Car;
use App\Models\CarModel;
use Illuminate\Database\Eloquent\Factories\Factory;

class CarFactory extends Factory
{
    protected $model = Car::class;

    public function definition(): array
    {
        return ['model_id' => CarModel::factory(), 'production_year' => 2020, 'trim_name' => 'Demó', 'base_horsepower' => 120, 'base_weight_kg' => 1250, 'body_type' => 'Ferdehátú', 'fuel' => 'Benzin', 'transmission' => 'Manuális', 'is_demo' => true];
    }
}
