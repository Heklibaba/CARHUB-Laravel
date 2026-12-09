<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Car;
use App\Models\PartCompatibility;
use App\Models\TuningCategory;
use App\Models\TuningPart;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VerifiedCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $vehicles = json_decode(file_get_contents(database_path('data/epa-cars.json')), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($vehicles): void {
            foreach ($vehicles as $vehicle) {
                $brand = Brand::firstOrCreate(['name' => $vehicle['make']]);
                $model = $brand->models()->firstOrCreate(['name' => $vehicle['model']]);
                $bmwWeight = match ($vehicle['id']) {
                    34270 => 1637, 34271 => 1624, default => null
                };
                Car::firstOrCreate(['epa_id' => $vehicle['id']], [
                    'model_id' => $model->id,
                    'production_year' => $vehicle['year'],
                    'trim_name' => $vehicle['trim'],
                    'body_type' => $vehicle['body'],
                    'fuel' => $vehicle['fuel'],
                    'transmission' => $vehicle['transmission'] === 'Automatic (variable gear ratios)'
                        ? 'Fokozatmentes automata'
                        : $vehicle['transmission'],
                    'engine_liters' => $vehicle['liters'],
                    'cylinders' => $vehicle['cylinders'],
                    'drive_type' => $vehicle['drive'] ?: null,
                    'epa_combined_mpg' => $vehicle['mpg'],
                    'base_horsepower' => $bmwWeight === null ? null : 304,
                    'base_torque_nm' => $bmwWeight === null ? null : 400,
                    'base_weight_kg' => $bmwWeight,
                    'specification_source_url' => $bmwWeight === null ? null : 'https://www.press.bmwgroup.com/canada/article/attachment/T0143790EN/219811#page=2',
                ]);
            }

            $this->parts();
        });
    }

    private function parts(): void
    {
        $products = [
            ['K&N', '33-2304', 'Betétszűrő', 'Légszűrő', 'https://www.knfilters.com/air-filters/33-2304-replacement-air-filter'],
            ['K&N', '33-3005', 'Betétszűrő', 'Légszűrő', 'https://www.knfilters.com/33-3005-replacement-air-filter'],
            ['K&N', '33-2350', 'Betétszűrő', 'Légszűrő', 'https://media.knfilters.com/prod/media/instructions/33-2350_inst.pdf'],
            ['K&N', '33-2398', 'Betétszűrő', 'Légszűrő', 'https://media.knfilters.com/prod/media/instructions/33-2398_inst.pdf'],
            ['K&N', '33-2392', 'Betétszűrő', 'Légszűrő', 'https://media.knfilters.com/prod/media/instructions/33-2392_inst.pdf'],
            ['Eibach', 'E10-20-031-02-22', 'Pro-Kit rugókészlet', 'Futómű', 'https://eibach.com/eps-search?make=BMW&model=435i&submodel=Coupe+F32&year=2014'],
            ['Eibach', 'E10-20-032-02-22', 'Pro-Kit rugókészlet', 'Futómű', 'https://eibach.com/product/E10-20-032-02-22'],
            ['Eibach', 'E10-20-037-01-22', 'Pro-Kit rugókészlet', 'Futómű', 'https://eibach.com/storage/instructions/D3536.pdf'],
        ];

        foreach ($products as [$manufacturer, $number, $name, $category, $url]) {
            $part = TuningPart::firstOrCreate(['manufacturer' => $manufacturer, 'part_number' => $number], [
                'category_id' => TuningCategory::firstOrCreate(['name' => $category])->id,
                'name' => $name.' '.$number,
                'product_url' => $url,
                'power_delta_hp' => $category === 'Futómű' ? 0 : null,
                'weight_delta_kg' => null,
                'torque_delta_nm' => $category === 'Futómű' ? 0 : null,
            ]);
            if ($number === 'E10-20-031-02-22') {
                foreach (Car::whereIn('epa_id', [34270, 34271])->get() as $car) {
                    PartCompatibility::firstOrCreate(['car_id' => $car->id, 'tuning_part_id' => $part->id], [
                        'fitment_notes' => 'A gyártó katalógusa szerint BMW 435i Coupé F32, gyári lengéscsillapítókkal tesztelve. Vásárlás előtt ellenőrizd a kivitelt.',
                    ]);
                }
            }
        }
    }
}
