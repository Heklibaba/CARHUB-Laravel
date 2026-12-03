<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GarageCarTuningPart extends Model
{
    use HasFactory;

    protected $fillable = ['tuning_part_id', 'quantity', 'notes'];

    public function garageCar(): BelongsTo
    {
        return $this->belongsTo(GarageCar::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(TuningPart::class, 'tuning_part_id');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(BuildStep::class);
    }

    public const STATES = ['planned' => 'Tervezett', 'ordered' => 'Megrendelt', 'purchased' => 'Megvásárolt', 'installed' => 'Beszerelt', 'removed' => 'Eltávolított', 'deleted' => 'Törölt'];

    public const TRANSITIONS = [
        'planned' => ['ordered', 'purchased', 'deleted'],
        'ordered' => ['purchased', 'deleted'],
        'purchased' => ['installed', 'deleted'],
        'installed' => ['removed'],
        'removed' => ['installed', 'deleted'],
        'deleted' => ['planned'],
    ];

    public function nextStates(): array
    {
        return array_intersect_key(self::STATES, array_flip(self::TRANSITIONS[$this->currentState()]));
    }

    public function currentState(): string
    {
        return $this->steps->sortByDesc(fn ($step) => $step->event_date->format('Y-m-d').str_pad((string) $step->id, 12, '0', STR_PAD_LEFT))->first()?->step_type ?? 'planned';
    }
}
