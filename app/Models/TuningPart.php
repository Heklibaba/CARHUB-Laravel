<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TuningPart extends Model
{
    use HasFactory;

    protected $fillable = ['category_id', 'name', 'manufacturer', 'reference_price_huf', 'product_url', 'power_delta_hp', 'weight_delta_kg', 'style_points', 'level', 'is_demo', 'torque_delta_nm', 'handling_points', 'part_number'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(TuningCategory::class, 'category_id');
    }

    public function cars(): BelongsToMany
    {
        return $this->belongsToMany(Car::class, 'part_compatibilities');
    }

    protected function casts(): array
    {
        return ['is_demo' => 'boolean'];
    }
}
