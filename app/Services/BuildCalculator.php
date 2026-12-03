<?php

namespace App\Services;

use App\Models\Car;
use App\Models\GarageCar;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Collection;

class BuildCalculator
{
    public const VERSION = 'edu-v2';

    public const LEVELS = ['stock' => 'Gyári', 'street' => 'Utcai', 'sport' => 'Sport', 'race' => 'Verseny'];

    public function calculate(Car|GarageCar $car, Collection $parts): array
    {
        $power = (int) ($car instanceof GarageCar ? $car->spec('base_horsepower') : $car->base_horsepower);
        $weight = (int) ($car instanceof GarageCar ? $car->spec('base_weight_kg') : $car->base_weight_kg);
        $torque = $car instanceof GarageCar ? $car->spec('base_torque_nm') : $car->base_torque_nm;
        $handling = 0;
        $cost = 0;
        $style = 0;
        foreach ($parts as $part) {
            $quantity = (int) ($part->pivot?->quantity ?? 1);
            $power += $part->power_delta_hp * $quantity;
            $torque = $torque === null || $part->torque_delta_nm === null
                ? null
                : $torque + $part->torque_delta_nm * $quantity;
            $handling += $part->handling_points ?? 0;
            $weight += $part->weight_delta_kg * $quantity;
            $cost += $part->reference_price_huf * $quantity;
            $style += $part->style_points;
        }
        $power = max(1, $power);
        $weight = max(300, $weight);

        return ['power' => $power, 'torque' => $torque === null ? null : max(0, (int) $torque), 'weight' => $weight, 'cost' => $cost, 'pi' => min(999, max(100, (int) round(100 + ($power / $weight) * 1800 + min(90, $handling)))), 'style' => min(100, max(0, $style)), 'acceleration' => round(max(2, 1.8 + 0.9 * $weight / $power), 1), 'version' => self::VERSION];
    }

    public function garageMetrics(GarageCar $car): array
    {
        $active = $car->buildParts->reject(fn ($entry) => in_array($entry->currentState(), ['deleted', 'removed'], true));
        $installed = $active->filter(fn ($entry) => $entry->currentState() === 'installed')->map(function ($entry) {
            $part = clone $entry->part;
            $part->setRelation('pivot', new Pivot(['quantity' => $entry->quantity]));

            return $part;
        });
        $steps = $car->buildParts->flatMap->steps;

        return [
            'installed' => $this->calculate($car, $installed),
            'plannedCost' => $active->sum(fn ($entry) => $entry->part->reference_price_huf * $entry->quantity),
            'actualCost' => $steps->sum('cost_huf'),
            'purchaseCost' => $steps->where('step_type', 'purchased')->sum('cost_huf'),
            'installationCost' => $steps->where('step_type', 'installed')->sum('cost_huf'),
            'activeCount' => $active->count(),
            'installedCount' => $installed->count(),
        ];
    }
}
