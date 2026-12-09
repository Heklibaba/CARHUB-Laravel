<?php

namespace App\Services;

use App\Models\Car;
use App\Models\GarageCar;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Collection;

class BuildCalculator
{
    public const VERSION = 'edu-v3';

    public const LEVELS = ['stock' => 'Gyári', 'street' => 'Utcai', 'sport' => 'Sport', 'race' => 'Verseny'];

    public function calculate(Car|GarageCar $car, Collection $parts): array
    {
        $power = $car instanceof GarageCar ? $car->spec('base_horsepower') : $car->base_horsepower;
        $weight = $car instanceof GarageCar ? $car->spec('base_weight_kg') : $car->base_weight_kg;
        $torque = $car instanceof GarageCar ? $car->spec('base_torque_nm') : $car->base_torque_nm;
        $handling = 0;
        $cost = 0;
        $style = 0;
        $powerGains = [];
        $torqueGains = [];
        foreach ($parts as $part) {
            $quantity = (int) ($part->pivot?->quantity ?? 1);
            if ($quantity < 1) {
                continue;
            }
            $category = $part->category_id ?? 0;
            $power = $this->applyEffect($power, $part->power_delta_hp, $category, $powerGains);
            $torque = $this->applyEffect($torque, $part->torque_delta_nm, $category, $torqueGains);
            $handling += $part->handling_points ?? 0;
            $weight = $weight === null || $part->weight_delta_kg === null ? null : $weight + $part->weight_delta_kg * $quantity;
            $cost = $cost === null || $part->reference_price_huf === null ? null : $cost + $part->reference_price_huf * $quantity;
            $style += $part->style_points;
        }
        $power = $power === null ? null : max(1, $power + array_sum($powerGains));
        $torque = $torque === null ? null : max(0, $torque + array_sum($torqueGains));
        $weight = $weight === null ? null : max(300, $weight);
        $hasPerformance = $power !== null && $weight !== null;

        return [
            'power' => $power, 'torque' => $torque, 'weight' => $weight, 'cost' => $cost,
            'pi' => $hasPerformance ? min(999, max(100, (int) round(100 + ($power / $weight) * 1800 + min(90, $handling)))) : null,
            'style' => min(100, max(0, $style)),
            'acceleration' => $hasPerformance ? round(max(2, 1.8 + 0.9 * $weight / $power), 1) : null,
            'version' => self::VERSION,
        ];
    }

    private function applyEffect(?int $base, ?int $effect, int $category, array &$gains): ?int
    {
        if ($base === null || $effect === null) {
            return null;
        }

        $gains[$category] = max($gains[$category] ?? 0, $effect);

        return $base + min(0, $effect);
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
            'plannedCost' => $active->contains(fn ($entry) => $entry->part->reference_price_huf === null)
                ? null
                : $active->sum(fn ($entry) => $entry->part->reference_price_huf * $entry->quantity),
            'actualCost' => $steps->sum('cost_huf'),
            'purchaseCost' => $steps->where('step_type', 'purchased')->sum('cost_huf'),
            'installationCost' => $steps->where('step_type', 'installed')->sum('cost_huf'),
            'activeCount' => $active->count(),
            'installedCount' => $installed->count(),
        ];
    }
}
