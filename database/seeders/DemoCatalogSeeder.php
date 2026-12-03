<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\TuningCategory;
use App\Models\TuningPart;
use Illuminate\Database\Seeder;

class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $brand = Brand::firstOrCreate(['name' => 'CARHUB Demó']);
        $cars = collect();
        foreach ([['Urban', 2020, '1.6', 120, 1250, 'Ferdehátú', 'Benzin', 'Manuális', 'catalog-urban.jpg'], ['Touring', 2022, '2.0', 180, 1700, 'SUV', 'Dízel', 'Automata', 'catalog-touring.jpg'], ['Sport', 2021, '2.0 Turbo', 250, 1450, 'Kupé', 'Benzin', 'Automata', 'catalog-sport.jpg']] as [$name, $year, $trim, $power, $weight, $body, $fuel, $transmission, $image]) {
            $model = CarModel::firstOrCreate(['brand_id' => $brand->id, 'name' => $name]);
            $cars->push(Car::firstOrCreate(['model_id' => $model->id, 'production_year' => $year, 'trim_name' => $trim], ['base_horsepower' => $power, 'base_torque_nm' => 2 * $power, 'engine_type' => 'Demó motor', 'base_weight_kg' => $weight, 'body_type' => $body, 'fuel' => $fuel, 'transmission' => $transmission, 'image_path' => 'assets/images/'.$image, 'is_demo' => true]));
        }
        foreach ([['Motor', 'Utcai motorszett', 120000, 12, 0, 0, 'street'], ['Futómű', 'Sport futóműszett', 210000, 0, -8, 15, 'sport'], ['Fék', 'Sport fékszett', 180000, 0, 3, 5, 'sport'], ['Kipufogó', 'Verseny kipufogó', 260000, 18, -12, 10, 'race'], ['Kerék', 'Utcai kerékszett', 190000, 0, -4, 25, 'street'], ['Megjelenés', 'Spoiler', 85000, 0, 3, 20, 'sport']] as [$category, $name, $price, $power, $weight, $style, $level]) {
            $category = TuningCategory::firstOrCreate(['name' => $category]);
            $part = TuningPart::firstOrCreate(['category_id' => $category->id, 'name' => $name], ['torque_delta_nm' => match ($category->name) {
                'Motor' => 28, 'Kipufogó' => 20, default => 0
            }, 'handling_points' => in_array($category->name, ['Futómű', 'Fék', 'Gumi'], true) ? 15 : 0, 'manufacturer' => 'CARHUB Demó', 'reference_price_huf' => $price, 'power_delta_hp' => $power, 'weight_delta_kg' => $weight, 'style_points' => $style, 'level' => $level, 'is_demo' => true]);
            $part->cars()->syncWithoutDetaching($cars->pluck('id')->all());
        }
    }
}
