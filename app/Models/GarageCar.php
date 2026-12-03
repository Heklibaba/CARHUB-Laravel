<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GarageCar extends Model
{
    use HasFactory;

    protected $fillable = ['car_id', 'custom_name', 'notes', 'manual_brand', 'manual_model', 'color', 'odometer_km', 'trim_name', 'production_year', 'engine_type', 'fuel', 'transmission', 'base_horsepower', 'base_torque_nm', 'base_weight_kg'];

    public const SPEC_LABELS = [
        'trim_name' => 'Kivitel',
        'production_year' => 'Évjárat',
        'engine_type' => 'Motor típusa',
        'fuel' => 'Üzemanyag',
        'transmission' => 'Váltó',
        'base_horsepower' => 'Gyári lóerő (LE)',
        'base_torque_nm' => 'Gyári nyomaték (Nm)',
        'base_weight_kg' => 'Tömeg (kg)',
    ];

    public function title(): string
    {
        return $this->car?->title() ?? $this->manual_brand.' '.$this->manual_model;
    }

    public function spec(string $field): mixed
    {
        return $this->getAttribute($field) ?? $this->car?->getAttribute($field);
    }

    public function availableParts(): Builder
    {
        $query = TuningPart::query();
        if ($this->car_id !== null) {
            $query->whereHas('cars', fn ($cars) => $cars->whereKey($this->car_id));
        }

        return $query;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function configurations(): HasMany
    {
        return $this->hasMany(Configuration::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(GarageCarImage::class);
    }

    public function buildParts(): HasMany
    {
        return $this->hasMany(GarageCarTuningPart::class);
    }
}
