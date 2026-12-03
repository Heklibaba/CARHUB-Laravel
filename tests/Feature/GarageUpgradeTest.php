<?php

use App\Models\User;
use App\Services\BuildCalculator;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

test('a manuálisan felvett autó csak a saját garázsban jelenik meg és szerkeszthető', function () {
    [$owner, $catalogCar] = prepareCarhub();
    $data = ['source' => 'manual', 'manual_brand' => 'Audi', 'manual_model' => 'A3', 'trim_name' => 'e-tron',
        'production_year' => 2017, 'engine_type' => '1.4 TFSI', 'fuel' => 'Hibrid', 'transmission' => 'Automata',
        'base_horsepower' => 150, 'base_torque_nm' => 250, 'base_weight_kg' => 1400,
        'custom_name' => 'Saját Audi', 'color' => 'Ezüst', 'odometer_km' => 120000];
    $this->actingAs($owner)->get(route('garage.create', ['source' => 'manual']))->assertOk()->assertSee('Gyári nyomaték');
    $this->get(route('garage.create', ['car' => $catalogCar->id]))->assertOk()->assertSee($catalogCar->base_horsepower);
    $this->post(route('garage.store'), array_replace($data, ['base_torque_nm' => -5]))->assertInvalid('base_torque_nm');
    $this->post(route('garage.store'), $data)->assertRedirect();
    $car = $owner->garageCars()->whereNull('car_id')->firstOrFail();
    $this->get(route('garage.show', $car))->assertOk()->assertSee('Audi A3')->assertSee('250 Nm');
    $this->put(route('garage.update', $car), array_replace($data, ['odometer_km' => 120001]))->assertRedirect();
    expect($car->refresh()->odometer_km)->toBe(120001);
    $this->actingAs(User::factory()->create())->get(route('garage.show', $car))->assertNotFound();
    $this->get(route('cars.index', ['q' => 'Audi']))->assertOk()->assertDontSee('e-tron');
});

test('több kép feltölthető, a hibás csomag elutasításra kerül és csak egy borító választható', function () {
    Storage::fake('local');
    [$owner, , $car] = prepareCarhub();
    $png = fn (string $name) => UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl6fH0AAAAASUVORK5CYII='));
    $this->actingAs($owner)->post(route('images.store', $car), [
        'photos' => [$png('first.png'), UploadedFile::fake()->create('bad.svg', 10, 'image/svg+xml')], 'sort_order' => 0,
    ])->assertInvalid('photos.1');
    $this->assertDatabaseCount('garage_car_images', 0);
    $this->post(route('images.store', $car), ['photos' => [$png('first.png'), $png('second.png')], 'sort_order' => 0])->assertRedirect();
    [$first, $second] = $car->images()->orderBy('id')->get()->all();
    Storage::disk('local')->assertExists([$first->image_path, $second->image_path]);
    $this->put(route('images.cover', [$car, $first]))->assertRedirect();
    $this->put(route('images.cover', [$car, $second]))->assertRedirect();
    expect($car->images()->where('is_cover', true)->sole()->id)->toBe($second->id);
    $this->actingAs(User::factory()->create())->put(route('images.cover', [$car, $first]))->assertNotFound();
});

test('a megrendelt alkatrész költsége külön kezelhető és csak beszerelés után módosítja a becslést', function () {
    [$owner, $catalogCar, $car] = prepareCarhub();
    $part = $catalogCar->compatibleParts()->firstOrFail();
    $catalogCar->update(['base_horsepower' => 150, 'base_torque_nm' => 250, 'base_weight_kg' => 1400]);
    $part->update(['power_delta_hp' => 30, 'torque_delta_nm' => 50]);
    $this->actingAs($owner)->post(route('build.store', $car), ['tuning_part_id' => $part->id, 'quantity' => 1])->assertRedirect();
    $entry = $car->buildParts()->sole();
    $event = fn (string $state, int $cost) => $this->post(route('build.event', [$car, $entry]), [
        'step_type' => $state, 'event_date' => today()->toDateString(), 'cost_huf' => $cost,
    ]);
    $estimate = fn () => (new BuildCalculator)->garageMetrics($car->fresh());
    $event('ordered', 0)->assertRedirect();
    expect($entry->fresh()->currentState())->toBe('ordered');
    expect($estimate()['installed']['power'])->toBe(150);
    $event('purchased', 50000)->assertRedirect();
    $event('installed', 5000)->assertRedirect();
    $metrics = $estimate();
    expect($metrics['installed']['power'])->toBe(180)
        ->and($metrics['installed']['torque'])->toBe(300)
        ->and($metrics['actualCost'])->toBe(55000);
});
