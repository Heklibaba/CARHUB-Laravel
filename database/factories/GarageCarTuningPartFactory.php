<?php

namespace Database\Factories;

use App\Models\GarageCar;
use App\Models\GarageCarTuningPart;
use App\Models\TuningPart;
use Illuminate\Database\Eloquent\Factories\Factory;

class GarageCarTuningPartFactory extends Factory
{
    protected $model = GarageCarTuningPart::class;

    public function definition(): array
    {
        return ['garage_car_id' => GarageCar::factory(), 'tuning_part_id' => TuningPart::factory(), 'quantity' => 1];
    }
}
