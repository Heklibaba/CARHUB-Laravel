<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Configuration extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'level', 'color_code', 'wheel_notes', 'spoiler_notes', 'bodykit_notes', 'calculation_version'];

    public function garageCar(): BelongsTo
    {
        return $this->belongsTo(GarageCar::class);
    }

    public function parts(): BelongsToMany
    {
        return $this->belongsToMany(TuningPart::class, 'configuration_parts')->withPivot('quantity');
    }
}
