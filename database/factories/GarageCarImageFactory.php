<?php

namespace Database\Factories;

use App\Models\GarageCar;
use App\Models\GarageCarImage;
use Illuminate\Database\Eloquent\Factories\Factory;

class GarageCarImageFactory extends Factory
{
    protected $model = GarageCarImage::class;

    public function definition(): array
    {
        return ['garage_car_id' => GarageCar::factory(), 'image_path' => 'testing/photo.jpg'];
    }
}
