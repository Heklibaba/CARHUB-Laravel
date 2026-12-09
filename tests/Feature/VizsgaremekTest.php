<?php

use App\Models\Brand;
use App\Models\Car;
use App\Models\User;
use Database\Seeders\DemoCatalogSeeder;
use Database\Seeders\VerifiedCatalogSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(LazilyRefreshDatabase::class);

test('a forrásolt katalógus ismételt feltöltése megőrzi a régi adatokat és nem duplikál', function () {
    $this->seed(DemoCatalogSeeder::class);
    $fixture = Car::where('is_demo', true)->firstOrFail();
    $this->seed(VerifiedCatalogSeeder::class);
    $count = Car::whereNotNull('epa_id')->count();
    expect($count)->toBeGreaterThan(500);
    expect(Brand::where('name', '!=', 'CARHUB Demó')->count())->toBeGreaterThanOrEqual(30);
    expect(Car::whereNotNull('epa_id')->min('production_year'))->toBe(2000);
    $this->seed(VerifiedCatalogSeeder::class);
    expect(Car::whereNotNull('epa_id')->count())->toBe($count);
    expect($fixture->fresh()->base_horsepower)->toBe($fixture->base_horsepower);
    $car = Car::where('epa_id', 34270)->firstOrFail();
    $this->get(route('cars.show', $car))->assertOk()->assertSee('EPA-adatlap')->assertSee('Gyártói műszaki forrás')->assertSee('304 LE');
    $noSpecs = Car::whereNotNull('epa_id')->whereNull('base_weight_kg')->firstOrFail();
    $this->get(route('cars.show', $noSpecs))->assertOk()->assertSee('Nincs adat');
    $this->get(route('parts.index', ['q' => 'E10-20-031-02-22', 'car' => $car->id]))
        ->assertOk()->assertSee('Árukereső')->assertSee('Ár az ajánlatokban');
    $owner = User::factory()->create();
    $garage = $owner->garageCars()->create(['car_id' => $noSpecs->id, 'custom_name' => 'Saját autó', 'base_horsepower' => 300]);
    $this->actingAs($owner)->get(route('workshop.index', $garage))
        ->assertOk()->assertSee('Beszerelt alkatrészekkel')->assertSee('— kg');
});

test('az asztali API csak adminfióknak enged CRUD műveletet, a kilépés visszavonja a tokent', function () {
    $normal = User::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);
    $this->postJson('/api/admin/brands', ['name' => 'API márka'])->assertUnauthorized();
    $this->postJson('/api/admin/session', ['email' => $normal->email, 'password' => 'password'])->assertUnauthorized();
    $session = $this->postJson('/api/admin/session', ['email' => $admin->email, 'password' => 'password'])->assertCreated();
    $headers = ['Authorization' => 'Bearer '.$session->json('token')];
    $result = $this->postJson('/api/admin/brands', ['name' => 'API márka'], $headers)->assertCreated();
    $url = '/api/admin/brands/'.$result->json('id');
    $this->getJson('/api/admin/brands?q=API', $headers)
        ->assertOk()->assertJsonPath('records.data.0.name', 'API márka');
    $this->putJson($url, ['name' => 'Új név'], $headers)->assertOk()->assertJsonPath('name', 'Új név');
    $this->deleteJson($url, [], $headers)->assertNoContent();
    $this->deleteJson('/api/admin/session', [], $headers)->assertNoContent();
    $this->getJson('/api/admin/brands', $headers)->assertUnauthorized();
    $this->getJson('/api/cars')->assertOk();
});

test('a műhelykereső legalább négycsillagos találatokat mutat és API-kulcs nélkül térképlinkre vált', function () {
    config(['services.google_places.key' => 'fake-test-key']);
    Http::fake(['places.googleapis.com/*' => Http::response(['places' => [
        ['rating' => 4.7, 'displayName' => ['text' => 'Jól értékelt műhely'], 'googleMapsUri' => 'https://maps.google.com/?cid=1'],
        ['rating' => 3.2, 'displayName' => ['text' => 'Alacsony értékelés'], 'googleMapsUri' => 'https://maps.google.com/?cid=2'],
    ]])]);
    $this->get(route('shops.index', ['city' => 'Vác']))->assertOk()->assertSee('Jól értékelt műhely')->assertDontSee('Alacsony értékelés');
    Http::assertSent(fn ($request) => $request['minRating'] === 4 && str_contains($request['textQuery'], 'Vác'));
    config(['services.google_places.key' => null]);
    $this->get(route('shops.index', ['city' => 'Vác']))->assertOk()->assertSee('Keresés a Google Térképen');
    Http::assertSentCount(1);
});
