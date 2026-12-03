<?php

namespace Database\Factories;

use App\Models\Configuration;
use App\Models\GarageCar;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConfigurationFactory extends Factory
{
    protected $model = Configuration::class;

    public function definition(): array
    {
        return ['garage_car_id' => GarageCar::factory(), 'name' => 'Tesztterv'];
    }
}
