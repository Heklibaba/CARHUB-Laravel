<?php

namespace Database\Factories;

use App\Models\Car;
use App\Models\GarageCar;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class GarageCarFactory extends Factory
{
    protected $model = GarageCar::class;

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'car_id' => Car::factory(), 'custom_name' => 'Tesztgarázs'];
    }
}
