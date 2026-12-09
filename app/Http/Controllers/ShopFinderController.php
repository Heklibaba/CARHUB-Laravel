<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ShopFinderController extends Controller
{
    public function __invoke(Request $request): View
    {
        $city = trim($request->validate(['city' => ['nullable', 'string', 'max:80']])['city'] ?? '');
        $query = trim('autó tuningműhely '.$city);
        $maps = 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => $query], '', '&', PHP_QUERY_RFC3986);
        $key = config('services.google_places.key');
        $places = null;
        if ($city !== '' && $key) {
            try {
                $response = Http::timeout(5)->withHeaders([
                    'X-Goog-Api-Key' => $key,
                    'X-Goog-FieldMask' => 'places.displayName,places.rating,places.userRatingCount,places.googleMapsUri,places.attributions',
                ])->post('https://places.googleapis.com/v1/places:searchText', [
                    'textQuery' => $query,
                    'languageCode' => 'hu',
                    'regionCode' => 'HU',
                    'minRating' => 4,
                    'pageSize' => 12,
                ]);
                if ($response->successful()) {
                    $places = collect($response->json('places', []))
                        ->filter(fn ($place) => ($place['rating'] ?? 0) >= 4
                            && ! empty($place['displayName']['text'])
                            && str_starts_with($place['googleMapsUri'] ?? '', 'https://maps.google.com/'))
                        ->sortByDesc('rating');
                }
            } catch (ConnectionException) {
                // A közvetlen térképes keresés hálózati hiba esetén is elérhető.
            }
        }

        return view('shops.index', compact('city', 'maps', 'places'));
    }
}
