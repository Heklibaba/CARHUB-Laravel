<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Car extends Model
{
    use HasFactory;

    protected $fillable = ['model_id', 'production_year', 'trim_name', 'base_horsepower', 'base_weight_kg', 'body_type', 'fuel', 'transmission', 'image_path', 'is_demo', 'engine_type', 'base_torque_nm', 'epa_id', 'engine_liters', 'cylinders', 'drive_type', 'epa_combined_mpg', 'specification_source_url'];

    public function sourceUrl(): ?string
    {
        return $this->epa_id ? 'https://www.fueleconomy.gov/feg/Find.do?action=sbs&id='.$this->epa_id : null;
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(CarModel::class, 'model_id');
    }

    public function garageCars(): HasMany
    {
        return $this->hasMany(GarageCar::class);
    }

    public function compatibleParts(): BelongsToMany
    {
        return $this->belongsToMany(TuningPart::class, 'part_compatibilities');
    }

    public function title(): string
    {
        return $this->model->brand->name.' '.$this->model->name;
    }

    protected function casts(): array
    {
        return ['is_demo' => 'boolean'];
    }
}
