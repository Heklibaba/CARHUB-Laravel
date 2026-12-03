<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConfigurationPart extends Model
{
    use HasFactory;

    protected $fillable = ['configuration_id', 'tuning_part_id', 'quantity'];

    public function configuration(): BelongsTo
    {
        return $this->belongsTo(Configuration::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(TuningPart::class, 'tuning_part_id');
    }
}
