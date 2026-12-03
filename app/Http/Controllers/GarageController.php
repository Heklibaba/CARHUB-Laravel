<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\GarageCar;
use App\Services\BuildCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class GarageController extends Controller
{
    public function index(Request $request): View
    {
        $query = $request->user()->garageCars()->with(['car.model.brand', 'images' => fn ($images) => $images->orderByDesc('is_cover')->orderBy('sort_order')->orderBy('id'), 'buildParts.part.category', 'buildParts.steps'])->withCount('configurations', 'buildParts');
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        if (! empty($data['q'])) {
            $query->where('custom_name', 'like', '%'.$data['q'].'%');
        }

        return view('garage.index', ['garageCars' => $query->latest()->paginate(12)->withQueryString()]);
    }

    public function create(Request $request): View
    {
        $manual = $request->query('source') === 'manual';
        $catalog = $manual ? collect() : Car::with('model.brand')->orderByDesc('production_year')->get();

        return view('garage.create', [
            'manual' => $manual,
            'catalog' => $catalog,
            'selected' => $catalog->firstWhere('id', $request->integer('car')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['source' => ['nullable', 'in:catalog,manual']]);
        $manual = $request->input('source') === 'manual';
        $legacy = ! $request->has('source');
        $data = $request->validate($this->carRules($manual, ! $legacy) + [
            'car_id' => $manual ? ['prohibited'] : ['required', 'integer', 'exists:cars,id'],
        ]);
        if ($manual) {
            $data['car_id'] = null;
        } else {
            $data = collect($data)->except(['manual_brand', 'manual_model'])->all();
            $catalogCar = Car::findOrFail($data['car_id']);
            foreach (array_keys(GarageCar::SPEC_LABELS) as $field) {
                if (array_key_exists($field, $data) && (string) $data[$field] === (string) $catalogCar->$field) {
                    unset($data[$field]);
                }
            }
        }
        $garageCar = $request->user()->garageCars()->create($data);

        return redirect()->route('garage.show', $garageCar)->with('status', 'Az autó bekerült a garázsodba. Most saját fotót is feltölthetsz hozzá.');
    }

    public function show(GarageCar $garageCar): View
    {
        Gate::authorize('view', $garageCar);
        $garageCar->load(['car.model.brand', 'images' => fn ($images) => $images->orderBy('sort_order')->orderBy('id'), 'configurations.parts', 'buildParts.part.category', 'buildParts.steps']);

        return view('garage.show', ['garageCar' => $garageCar, 'metrics' => (new BuildCalculator)->garageMetrics($garageCar)]);
    }

    public function update(Request $request, GarageCar $garageCar): RedirectResponse
    {
        Gate::authorize('update', $garageCar);
        $data = $request->validate($this->carRules($garageCar->car_id === null, $request->has('color')));
        if ($garageCar->car_id !== null) {
            unset($data['manual_brand'], $data['manual_model']);
            $garageCar->loadMissing('car');
            foreach (array_keys(GarageCar::SPEC_LABELS) as $field) {
                if (array_key_exists($field, $data) && (string) $data[$field] === (string) $garageCar->car->$field) {
                    $data[$field] = null;
                }
            }
        }
        $garageCar->update($data);

        return back()->with('status', 'A garázsautó adatait mentettük.');
    }

    private function carRules(bool $manual, bool $requireColor): array
    {
        $presence = $manual ? 'required' : 'nullable';

        return [
            'custom_name' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'manual_brand' => [$presence, 'string', 'max:80'],
            'manual_model' => [$presence, 'string', 'max:100'],
            'trim_name' => [$presence, 'string', 'max:100'],
            'production_year' => [$presence, 'integer', 'between:1886,'.(date('Y') + 1)],
            'engine_type' => [$presence, 'string', 'max:80'],
            'fuel' => [$presence, 'string', 'max:30'],
            'transmission' => [$presence, 'string', 'max:30'],
            'base_horsepower' => [$presence, 'integer', 'between:1,3000'],
            'base_torque_nm' => [$presence, 'integer', 'between:1,10000'],
            'base_weight_kg' => [$presence, 'integer', 'between:300,30000'],
            'color' => [$requireColor ? 'required' : 'nullable', 'string', 'max:60'],
            'odometer_km' => ['nullable', 'integer', 'between:0,9999999'],
        ];
    }

    public function destroy(GarageCar $garageCar): RedirectResponse
    {
        Gate::authorize('delete', $garageCar);
        $paths = $garageCar->images()->pluck('image_path')->all();
        $garageCar->delete();
        Storage::disk('local')->delete($paths);

        return redirect()->route('garage.index')->with('status', 'Az autót és a hozzá tartozó adatokat töröltük.');
    }
}
