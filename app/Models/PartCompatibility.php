<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartCompatibility extends Model
{
    use HasFactory;

    protected $fillable = ['car_id', 'tuning_part_id', 'fitment_notes'];

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(TuningPart::class, 'tuning_part_id');
    }

    public $timestamps = false;
}
