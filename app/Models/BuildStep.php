<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuildStep extends Model
{
    use HasFactory;

    protected $fillable = ['step_type', 'event_date', 'cost_huf', 'notes'];

    public function buildPart(): BelongsTo
    {
        return $this->belongsTo(GarageCarTuningPart::class, 'garage_car_tuning_part_id');
    }

    protected function casts(): array
    {
        return ['event_date' => 'date'];
    }
}
