<?php

namespace Database\Factories;

use App\Models\Configuration;
use App\Models\ConfigurationPart;
use App\Models\TuningPart;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConfigurationPartFactory extends Factory
{
    protected $model = ConfigurationPart::class;

    public function definition(): array
    {
        return ['configuration_id' => Configuration::factory(), 'tuning_part_id' => TuningPart::factory(), 'quantity' => 1];
    }
}
