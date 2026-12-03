<?php

namespace App\Http\Controllers;

use App\Models\GarageCar;
use App\Models\GarageCarTuningPart;
use App\Services\BuildCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BuildController extends Controller
{
    public function index(GarageCar $garageCar): View
    {
        Gate::authorize('view', $garageCar);
        $garageCar->load('car.model.brand', 'buildParts.part.category', 'buildParts.steps.buildPart.part');

        return view('build.index', ['garageCar' => $garageCar, 'parts' => $garageCar->availableParts()->orderBy('name')->get(), 'events' => $garageCar->buildParts->flatMap->steps->sortByDesc(fn ($step) => $step->event_date->format('Y-m-d').str_pad((string) $step->id, 12, '0', STR_PAD_LEFT)), 'actualCost' => $garageCar->buildParts->flatMap->steps->sum('cost_huf'), 'metrics' => (new BuildCalculator)->garageMetrics($garageCar)]);
    }

    public function store(Request $request, GarageCar $garageCar): RedirectResponse
    {
        Gate::authorize('update', $garageCar);
        $data = $request->validate(['tuning_part_id' => ['required', 'integer'], 'quantity' => ['required', 'integer', 'between:1,10'], 'notes' => ['nullable', 'string', 'max:1000']]);
        if (! $garageCar->availableParts()->where('tuning_parts.id', $data['tuning_part_id'])->exists()) {
            throw ValidationException::withMessages(['tuning_part_id' => 'Ez az alkatrész nem kompatibilis az autóval.']);
        }
        if ($garageCar->car_id === null) {
            $request->validate(['fitment_confirmed' => ['accepted']], ['fitment_confirmed.accepted' => 'Erősítsd meg, hogy ellenőrizted az illeszkedést.']);
        }
        DB::transaction(function () use ($garageCar, $data): void {
            $garageCar->lockForUpdate()->findOrFail($garageCar->id);
            if ($garageCar->buildParts()->where('tuning_part_id', $data['tuning_part_id'])->exists()) {
                throw ValidationException::withMessages(['tuning_part_id' => 'Ez az alkatrész már szerepel a buildben. A meglévő sorhoz rögzíts új eseményt.']);
            }
            $part = $garageCar->buildParts()->create($data);
            $part->steps()->create(['step_type' => 'planned', 'event_date' => today(), 'cost_huf' => 0]);
        });

        return back()->with('status', 'Az alkatrész tervezett állapotban bekerült a buildbe.');
    }

    public function event(Request $request, GarageCar $garageCar, GarageCarTuningPart $buildPart): RedirectResponse
    {
        Gate::authorize('update', $garageCar);
        $data = $request->validate(['step_type' => ['required', Rule::in(array_keys(GarageCarTuningPart::STATES))], 'event_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'cost_huf' => ['required', 'integer', 'between:0,2000000000'], 'notes' => ['nullable', 'string', 'max:1000']]);
        DB::transaction(function () use ($buildPart, $data): void {
            $buildPart = GarageCarTuningPart::whereKey($buildPart->id)->lockForUpdate()->firstOrFail();
            $last = $buildPart->steps()->orderByDesc('event_date')->orderByDesc('id')->first();
            if (! in_array($data['step_type'], GarageCarTuningPart::TRANSITIONS[$last?->step_type ?? 'planned'], true)) {
                throw ValidationException::withMessages(['step_type' => 'Ez az állapotváltás nem következhet a jelenlegi állapotból.']);
            }
            if ($last && $data['event_date'] < $last->event_date->format('Y-m-d')) {
                throw ValidationException::withMessages(['event_date' => 'Az esemény nem előzheti meg az előző buildeseményt.']);
            }
            $buildPart->steps()->create($data);
        });

        return back()->with('status', 'A buildeseményt és a tényleges költséget mentettük.');
    }
}
