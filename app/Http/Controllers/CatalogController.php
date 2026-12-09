<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Car;
use App\Models\TuningCategory;
use App\Models\TuningPart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'brand' => ['nullable', 'integer', 'exists:brands,id'], 'year' => ['nullable', 'integer', 'between:1886,2100'], 'body' => ['nullable', 'string', 'max:30']]);
        $query = Car::with('model.brand');
        if ($search = trim($filters['q'] ?? '')) {
            $query->where(function ($query) use ($search): void {
                $query->where('trim_name', 'like', '%'.$search.'%')->orWhereHas('model', fn ($models) => $models->where('name', 'like', '%'.$search.'%')->orWhereHas('brand', fn ($brands) => $brands->where('name', 'like', '%'.$search.'%')));
            });
        }
        if (! empty($filters['brand'])) {
            $query->whereHas('model', fn ($models) => $models->where('brand_id', $filters['brand']));
        }
        if (! empty($filters['year'])) {
            $query->where('production_year', $filters['year']);
        }
        if (! empty($filters['body'])) {
            $query->where('body_type', $filters['body']);
        }

        return view('catalog.index', ['cars' => $query->orderByDesc('production_year')->orderBy('id')->paginate(9)->withQueryString(), 'brands' => Brand::orderBy('name')->get(), 'filters' => $filters]);
    }

    public function show(Car $car): View
    {
        return view('catalog.show', ['car' => $car->load('model.brand')]);
    }

    public function parts(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'category' => ['nullable', 'integer', 'exists:tuning_categories,id'], 'car' => ['nullable', 'integer', 'exists:cars,id']]);
        $query = TuningPart::with('category');
        if (! empty($filters['q'])) {
            $query->where(fn ($parts) => $parts->where('name', 'like', '%'.$filters['q'].'%')->orWhere('part_number', 'like', '%'.$filters['q'].'%')->orWhere('manufacturer', 'like', '%'.$filters['q'].'%'));
        }
        if (! empty($filters['category'])) {
            $query->where('category_id', $filters['category']);
        }
        if (! empty($filters['car'])) {
            $query->whereHas('cars', fn ($cars) => $cars->where('cars.id', $filters['car']));
        }

        return view('parts.index', ['parts' => $query->orderBy('name')->paginate(15)->withQueryString(), 'categories' => TuningCategory::orderBy('name')->get(), 'cars' => Car::with('model.brand')->get(), 'filters' => $filters]);
    }
}
