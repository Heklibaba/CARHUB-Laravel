<?php

namespace Database\Factories;

use App\Models\TuningCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class TuningCategoryFactory extends Factory
{
    protected $model = TuningCategory::class;

    public function definition(): array
    {
        return ['name' => fake()->unique()->word()];
    }
}
