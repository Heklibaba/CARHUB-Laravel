<?php

namespace Database\Factories;

use App\Models\BuildStep;
use App\Models\GarageCarTuningPart;
use Illuminate\Database\Eloquent\Factories\Factory;

class BuildStepFactory extends Factory
{
    protected $model = BuildStep::class;

    public function definition(): array
    {
        return ['garage_car_tuning_part_id' => GarageCarTuningPart::factory(), 'step_type' => 'planned', 'event_date' => today(), 'cost_huf' => 0];
    }
}
