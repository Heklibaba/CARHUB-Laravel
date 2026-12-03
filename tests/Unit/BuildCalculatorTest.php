<?php

use App\Models\Car;
use App\Models\TuningPart;
use App\Services\BuildCalculator;
use Illuminate\Database\Eloquent\Relations\Pivot;

test('a becslés a mennyiséget és a referenciaárat számolja, a spoiler nem növeli a lóerőt', function () {
    $car = new Car(['base_horsepower' => 100, 'base_weight_kg' => 1000]);
    $part = new TuningPart(['power_delta_hp' => 0, 'weight_delta_kg' => 3, 'reference_price_huf' => 10000, 'style_points' => 20]);
    $part->setRelation('pivot', new Pivot(['quantity' => 2]));

    $result = (new BuildCalculator)->calculate($car, collect([$part]));

    expect($result)->toMatchArray(['power' => 100, 'weight' => 1006, 'cost' => 20000, 'style' => 20, 'pi' => 279, 'acceleration' => 10.9, 'version' => 'edu-v2']);
});

test('a gyári terv nem tartalmaz alkatrészköltséget, a mutatók a megadott tartományban maradnak', function () {
    $car = new Car(['base_horsepower' => 3000, 'base_weight_kg' => 300]);

    $result = (new BuildCalculator)->calculate($car, collect());

    expect($result)->toMatchArray(['power' => 3000, 'weight' => 300, 'cost' => 0, 'style' => 0, 'pi' => 999, 'acceleration' => 2.0]);
});
