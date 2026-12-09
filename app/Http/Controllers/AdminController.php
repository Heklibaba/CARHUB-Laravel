<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\PartCompatibility;
use App\Models\TuningCategory;
use App\Models\TuningPart;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public const TYPES = ['brands' => [Brand::class, 'Márkák'], 'models' => [CarModel::class, 'Modellek'], 'cars' => [Car::class, 'Autóváltozatok'], 'categories' => [TuningCategory::class, 'Kategóriák'], 'parts' => [TuningPart::class, 'Alkatrészek'], 'compatibilities' => [PartCompatibility::class, 'Kompatibilitás']];

    public function fields(string $type): array
    {
        return match ($type) {
            'brands', 'categories' => ['name' => 'Név'],
            'models' => ['brand_id' => 'Márka', 'name' => 'Modellnév'],
            'cars' => ['model_id' => 'Modell', 'production_year' => 'Évjárat', 'trim_name' => 'Kivitel', 'base_horsepower' => 'Gyári teljesítmény (LE)', 'base_torque_nm' => 'Gyári nyomaték (Nm)', 'engine_type' => 'Motor típusa', 'engine_liters' => 'Hengerűrtartalom (l)', 'cylinders' => 'Hengerek száma', 'drive_type' => 'Hajtás', 'epa_combined_mpg' => 'EPA vegyes MPG', 'base_weight_kg' => 'Gyári tömeg (kg)', 'body_type' => 'Karosszéria', 'fuel' => 'Üzemanyag', 'transmission' => 'Váltó', 'image_path' => 'Kép helyi útvonala', 'is_demo' => 'Demóadat (0 vagy 1)'],
            'parts' => ['category_id' => 'Kategória', 'name' => 'Alkatrész', 'manufacturer' => 'Gyártó', 'part_number' => 'Cikkszám', 'reference_price_huf' => 'Referenciaár (Ft)', 'product_url' => 'Termék URL', 'power_delta_hp' => 'Becsült eltérés (LE)', 'torque_delta_nm' => 'Becsült eltérés (Nm)', 'handling_points' => 'Futómű-, fék- vagy gumipont (0–30)', 'weight_delta_kg' => 'Becsült tömegeltérés (kg)', 'style_points' => 'Stíluspont', 'level' => 'Szint: street / sport / race', 'is_demo' => 'Demóadat (0 vagy 1)'],
            'compatibilities' => ['car_id' => 'Autóváltozat', 'tuning_part_id' => 'Alkatrész', 'fitment_notes' => 'Illesztési megjegyzés'],
            default => abort(404),
        };
    }

    public function index(Request $request, string $type = 'cars'): View
    {
        Gate::authorize('admin');
        abort_unless(isset(self::TYPES[$type]), 404);
        $class = self::TYPES[$type][0];

        return view('admin.index', ['type' => $type, 'types' => self::TYPES, 'fields' => $this->fields($type), 'records' => $class::orderByDesc('id')->paginate(10), 'editing' => $request->filled('edit') ? $class::findOrFail($request->integer('edit')) : null, 'options' => ['brand_id' => Brand::pluck('name', 'id'), 'model_id' => CarModel::with('brand')->get()->mapWithKeys(fn ($model) => [$model->id => $model->brand->name.' '.$model->name]), 'category_id' => TuningCategory::pluck('name', 'id'), 'car_id' => Car::with('model.brand')->get()->mapWithKeys(fn ($car) => [$car->id => $car->title().' · '.$car->trim_name]), 'tuning_part_id' => TuningPart::pluck('name', 'id')]]);
    }

    public function apiIndex(Request $request, string $type): JsonResponse
    {
        Gate::authorize('admin');
        abort_unless(isset(self::TYPES[$type]), 404);
        $class = self::TYPES[$type][0];
        $fields = $this->fields($type);
        $search = trim($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '');
        $query = $class::query();
        if ($search !== '') {
            $column = match ($type) {
                'cars' => 'trim_name',
                'compatibilities' => 'fitment_notes',
                default => 'name',
            };
            $query->where($column, 'like', '%'.$search.'%');
        }

        return response()->json(['fields' => $fields, 'records' => $query->orderByDesc('id')->paginate(30)]);
    }

    public function save(Request $request, string $type, ?int $record = null): RedirectResponse|JsonResponse
    {
        Gate::authorize('admin');
        abort_unless(isset(self::TYPES[$type]), 404);
        $class = self::TYPES[$type][0];
        $rules = match ($type) {
            'brands' => ['name' => ['required', 'string', 'max:80', Rule::unique('brands')->ignore($record)]],
            'categories' => ['name' => ['required', 'string', 'max:80', Rule::unique('tuning_categories')->ignore($record)]],
            'models' => ['brand_id' => ['required', 'integer', 'exists:brands,id'], 'name' => ['required', 'string', 'max:100', Rule::unique('car_models')->where('brand_id', $request->input('brand_id'))->ignore($record)]],
            'cars' => ['model_id' => ['required', 'integer', 'exists:car_models,id'], 'production_year' => ['required', 'integer', 'between:1886,2100'], 'trim_name' => ['required', 'string', 'max:100'], 'base_torque_nm' => ['nullable', 'integer', 'between:1,10000'], 'engine_type' => ['nullable', 'string', 'max:80'], 'engine_liters' => ['nullable', 'numeric', 'between:0.1,20'], 'cylinders' => ['nullable', 'integer', 'between:1,20'], 'drive_type' => ['nullable', 'string', 'max:40'], 'epa_combined_mpg' => ['nullable', 'integer', 'between:1,500'], 'base_horsepower' => ['nullable', 'integer', 'between:1,3000'], 'base_weight_kg' => ['nullable', 'integer', 'between:300,10000'], 'body_type' => ['required', 'string', 'max:30'], 'fuel' => ['required', 'string', 'max:30'], 'transmission' => ['required', 'string', 'max:30'], 'image_path' => ['nullable', 'regex:~^assets/images/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$~'], 'is_demo' => ['required', 'boolean']],
            'parts' => ['category_id' => ['required', 'integer', 'exists:tuning_categories,id'], 'name' => ['required', 'string', 'max:120'], 'manufacturer' => ['nullable', 'required_with:part_number', 'string', 'max:100'], 'part_number' => ['nullable', 'string', 'max:80', Rule::unique('tuning_parts')->where('manufacturer', $request->input('manufacturer'))->ignore($record)], 'reference_price_huf' => ['nullable', 'integer', 'between:0,2000000000'], 'product_url' => ['nullable', 'url:http,https', 'max:1000'], 'torque_delta_nm' => ['nullable', 'integer', 'between:-1000,3000'], 'handling_points' => ['nullable', 'integer', 'between:0,30'], 'power_delta_hp' => ['nullable', 'integer', 'between:-500,1000'], 'weight_delta_kg' => ['nullable', 'integer', 'between:-500,500'], 'style_points' => ['required', 'integer', 'between:0,100'], 'level' => ['required', Rule::in(['street', 'sport', 'race'])], 'is_demo' => ['required', 'boolean']],
            'compatibilities' => ['car_id' => ['required', 'integer', 'exists:cars,id'], 'tuning_part_id' => ['required', 'integer', 'exists:tuning_parts,id', Rule::unique('part_compatibilities')->where('car_id', $request->input('car_id'))->ignore($record)], 'fitment_notes' => ['nullable', 'string', 'max:1000']],
        };
        $data = $request->validate($rules);
        if ($type === 'parts') {
            $data['handling_points'] = $data['handling_points'] ?? 0;
        }
        $model = $record === null ? new $class : $class::findOrFail($record);
        $model->fill($data)->save();

        if ($request->is('api/*')) {
            return response()->json($model->fresh(), $record === null ? 201 : 200);
        }

        return redirect()->route('admin.index', $type)->with('status', 'Az adatot mentettük.');
    }

    public function destroy(Request $request, string $type, int $record): RedirectResponse|Response
    {
        Gate::authorize('admin');
        abort_unless(isset(self::TYPES[$type]), 404);
        $class = self::TYPES[$type][0];
        try {
            $class::findOrFail($record)->delete();
        } catch (QueryException $exception) {
            if (in_array((string) $exception->getCode(), ['23000', '23503'], true)) {
                throw ValidationException::withMessages(['record' => 'Ez az adat használatban van. Először a kapcsolódó rekordokat rendezd.']);
            }
            throw $exception;
        }

        return $request->is('api/*') ? response()->noContent() : back()->with('status', 'Az adatot töröltük.');
    }
}
