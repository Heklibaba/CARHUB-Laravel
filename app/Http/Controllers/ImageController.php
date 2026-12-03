<?php

namespace App\Http\Controllers;

use App\Models\GarageCar;
use App\Models\GarageCarImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ImageController extends Controller
{
    public function store(Request $request, GarageCar $garageCar): RedirectResponse
    {
        Gate::authorize('update', $garageCar);
        // A korábbi egyképes űrlap kéréseit is fogadjuk.
        $legacy = ! $request->has('photos') && $request->has('photo');
        $photoRules = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'];
        $data = $request->validate([
            ...($legacy ? ['photo' => $photoRules] : [
                'photos' => ['required', 'array', 'min:1', 'max:5'],
                'photos.*' => $photoRules,
            ]),
            'caption' => ['nullable', 'string', 'max:160'],
            'sort_order' => ['required', 'integer', 'between:0,9999'],
        ], [], ['photos.*' => 'fotó']);
        $paths = [];
        try {
            foreach ($legacy ? [$request->file('photo')] : $request->file('photos') as $photo) {
                $path = $photo->store('garage', 'local');
                abort_unless($path, 500);
                $paths[] = $path;
            }
            DB::transaction(function () use ($garageCar, $data, $paths): void {
                GarageCar::whereKey($garageCar->id)->lockForUpdate()->firstOrFail();
                foreach ($paths as $path) {
                    $garageCar->images()->create([
                        'image_path' => $path,
                        'caption' => $data['caption'] ?? null,
                        'sort_order' => $data['sort_order'],
                    ]);
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($paths);
            throw $exception;
        }

        return back()->with('status', 'A fotókat feltöltöttük az autóhoz.');
    }

    public function show(GarageCar $garageCar, GarageCarImage $image): StreamedResponse
    {
        Gate::authorize('view', $garageCar);
        abort_unless(Storage::disk('local')->exists($image->image_path), 404);

        return Storage::disk('local')->response($image->image_path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function update(Request $request, GarageCar $garageCar, GarageCarImage $image): RedirectResponse
    {
        Gate::authorize('update', $garageCar);
        $image->update($request->validate(['caption' => ['nullable', 'string', 'max:160'], 'sort_order' => ['required', 'integer', 'between:0,9999']]));

        return back()->with('status', 'A fotó adatait mentettük.');
    }

    public function cover(GarageCar $garageCar, GarageCarImage $image): RedirectResponse
    {
        Gate::authorize('update', $garageCar);
        DB::transaction(function () use ($garageCar, $image): void {
            GarageCar::whereKey($garageCar->id)->lockForUpdate()->firstOrFail();
            $cover = $garageCar->images()->findOrFail($image->id);
            $garageCar->images()->where('is_cover', true)->update(['is_cover' => false]);
            $cover->is_cover = true;
            $cover->save();
        });

        return back()->with('status', 'Beállítottuk a borítóképet.');
    }

    public function destroy(GarageCar $garageCar, GarageCarImage $image): RedirectResponse
    {
        Gate::authorize('delete', $garageCar);
        $path = $image->image_path;
        $image->delete();
        Storage::disk('local')->delete($path);

        return back()->with('status', 'A fotót töröltük.');
    }
}
