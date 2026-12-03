<?php

namespace Database\Factories;

use App\Models\Car;
use App\Models\PartCompatibility;
use App\Models\TuningPart;
use Illuminate\Database\Eloquent\Factories\Factory;

class PartCompatibilityFactory extends Factory
{
    protected $model = PartCompatibility::class;

    public function definition(): array
    {
        return ['car_id' => Car::factory(), 'tuning_part_id' => TuningPart::factory()];
    }
}
