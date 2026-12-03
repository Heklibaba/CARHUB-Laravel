<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GarageCarImage extends Model
{
    use HasFactory;

    protected $fillable = ['image_path', 'caption', 'sort_order'];

    public function garageCar(): BelongsTo
    {
        return $this->belongsTo(GarageCar::class);
    }
}
