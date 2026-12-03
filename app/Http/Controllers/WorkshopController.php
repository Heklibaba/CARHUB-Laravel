<?php

namespace App\Http\Controllers;

use App\Models\Configuration;
use App\Models\GarageCar;
use App\Services\BuildCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WorkshopController extends Controller
{
    public function select(Request $request): View
    {
        return view('workshop.select', ['garageCars' => $request->user()->garageCars()->with('car.model.brand')->latest()->get()]);
    }

    public function index(Request $request, GarageCar $garageCar, BuildCalculator $calculator): View
    {
        Gate::authorize('view', $garageCar);
        $garageCar->load('car.model.brand', 'buildParts.part.category', 'buildParts.steps');
        $configuration = $request->filled('configuration') ? $garageCar->configurations()->with('parts')->findOrFail($request->integer('configuration')) : null;

        return view('workshop.index', ['garageCar' => $garageCar, 'parts' => $garageCar->availableParts()->with('category')->orderBy('category_id')->orderBy('id')->get(), 'configuration' => $configuration, 'estimate' => $calculator->calculate($garageCar, $configuration?->parts ?? collect()), 'metrics' => $calculator->garageMetrics($garageCar), 'fitments' => $garageCar->car?->compatibleParts()->withPivot('fitment_notes')->get()->keyBy('id') ?? collect()]);
    }

    public function store(Request $request, GarageCar $garageCar): RedirectResponse
    {
        Gate::authorize('update', $garageCar);
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string', 'max:2000'], 'level' => ['required', Rule::in(array_keys(BuildCalculator::LEVELS))], 'color_code' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'wheel_notes' => ['nullable', 'string', 'max:120'], 'spoiler_notes' => ['nullable', 'string', 'max:120'], 'bodykit_notes' => ['nullable', 'string', 'max:120'], 'quantities' => ['nullable', 'array', 'max:100'], 'quantities.*' => ['required', 'integer', 'between:0,10']]);
        $compatible = $garageCar->availableParts()->pluck('tuning_parts.id')->all();
        $selected = [];
        foreach ($data['quantities'] ?? [] as $id => $quantity) {
            if (! ctype_digit((string) $id) || ! in_array((int) $id, array_map('intval', $compatible), true)) {
                throw ValidationException::withMessages(['quantities' => 'Csak az autóval kompatibilis alkatrész menthető.']);
            }
            if ($quantity > 0) {
                $selected[$id] = ['quantity' => $quantity];
            }
        }
        if ($garageCar->car_id === null && $selected !== []) {
            $request->validate(['fitment_confirmed' => ['accepted']], ['fitment_confirmed.accepted' => 'Erősítsd meg, hogy ellenőrizted a kiválasztott alkatrészek illeszkedését.']);
        }
        unset($data['quantities']);
        DB::transaction(function () use ($garageCar, $data, $selected): void {
            $configuration = $garageCar->configurations()->create($data + ['calculation_version' => BuildCalculator::VERSION]);
            $configuration->parts()->attach($selected);
        });

        return redirect()->route('garage.show', $garageCar)->with('status', 'Az összeállítást új tervként elmentettük. A korábbi buildesemények nem változtak.');
    }

    public function destroy(GarageCar $garageCar, Configuration $configuration): RedirectResponse
    {
        Gate::authorize('update', $garageCar);
        $configuration->delete();

        return redirect()->route('garage.show', $garageCar)->with('status', 'A konfigurációt töröltük. A Build Tracker adatai megmaradtak.');
    }
}
