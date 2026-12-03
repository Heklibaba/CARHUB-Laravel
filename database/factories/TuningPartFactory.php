<?php

namespace Database\Factories;

use App\Models\TuningCategory;
use App\Models\TuningPart;
use Illuminate\Database\Eloquent\Factories\Factory;

class TuningPartFactory extends Factory
{
    protected $model = TuningPart::class;

    public function definition(): array
    {
        return ['category_id' => TuningCategory::factory(), 'name' => 'Demó alkatrész', 'reference_price_huf' => 10000, 'is_demo' => true];
    }
}
