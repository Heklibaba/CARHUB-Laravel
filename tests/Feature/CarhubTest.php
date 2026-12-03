<?php

use App\Models\Car;
use App\Models\TuningPart;
use App\Models\User;
use Database\Seeders\DemoCatalogSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

function prepareCarhub(): array
{
    (new DemoCatalogSeeder)->run();
    $user = User::factory()->create();
    $car = Car::with('model.brand')->firstOrFail();
    $garage = $user->garageCars()->create(['car_id' => $car->id, 'custom_name' => 'Saját tesztautó']);

    return [$user, $car, $garage];
}

test('a vendég böngészhet és kereshet a katalógusban, a garázshoz belépés kell', function () {
    [$user, $car] = prepareCarhub();

    $this->get(route('cars.index', ['q' => 'Urban']))->assertOk()->assertSee('Urban')->assertDontSee('Touring');
    $this->get(route('cars.index', ['q' => 'nemletezo']))->assertOk()->assertSee('Nincs ilyen autó');
    $this->get(route('cars.show', $car))->assertOk()->assertSee('Demómodell');
    $this->get(route('parts.index'))->assertOk()->assertSee('Referenciaárak');
    $this->get(route('garage.index'))->assertRedirect(route('login'));
    $this->get(route('workshop.select'))->assertRedirect(route('login'));
    $this->actingAs($user)->get(route('workshop.select'))->assertOk()->assertSee('Saját tesztautó');
});

test('a regisztráció hash-eli a jelszót és nem fogad adminjogot a kérésből', function () {
    $this->post(route('register.store'), ['name' => 'Teszt', 'email' => 'teszt@example.test', 'password' => 'safe-password', 'password_confirmation' => 'safe-password', 'is_admin' => true])->assertRedirect(route('garage.index'));

    $user = User::where('email', 'teszt@example.test')->firstOrFail();
    expect(Hash::check('safe-password', $user->password))->toBeTrue();
    expect($user->is_admin)->toBeFalse();
    $this->assertAuthenticatedAs($user);
});

test('a regisztráció elutasítja a hibás adatokat és az ismétlődő e-mail-címet', function () {
    $user = User::factory()->create();

    $this->post(route('register.store'), ['name' => '', 'email' => 'hibas', 'password' => 'abc', 'password_confirmation' => 'mas'])->assertInvalid(['name', 'email', 'password']);
    $this->post(route('register.store'), ['name' => 'Teszt', 'email' => $user->email, 'password' => 'safe-password', 'password_confirmation' => 'safe-password'])->assertInvalid('email');
});

test('a belépés elutasítja a hibás jelszót, a kilépés lezárja a munkamenetet', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])->assertInvalid('email');
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('garage.index'));
    $this->assertAuthenticatedAs($user);
    $this->post(route('logout'))->assertRedirect(route('home'));
    $this->assertGuest();
});

test('egy másik felhasználó egyik saját garázsfolyamathoz sem fér hozzá', function () {
    [$owner, $car, $garage] = prepareCarhub();
    $stranger = User::factory()->create();
    $this->actingAs($stranger);

    $this->get(route('garage.show', $garage))->assertNotFound();
    $this->put(route('garage.update', $garage), ['custom_name' => 'lopott'])->assertNotFound();
    $this->delete(route('garage.destroy', $garage))->assertNotFound();
    $this->get(route('workshop.index', $garage))->assertNotFound();
    $this->get(route('build.index', $garage))->assertNotFound();
    $this->post(route('images.store', $garage))->assertNotFound();
    $this->get(route('garage.index'))->assertDontSee('Saját tesztautó');
    $this->assertDatabaseHas('garage_cars', ['id' => $garage->id, 'user_id' => $owner->id]);
});

test('egy típusból több saját autó is menthető és a név biztonságosan jelenik meg', function () {
    [$user, $car, $garage] = prepareCarhub();
    $this->actingAs($user);

    $this->post(route('garage.store'), ['car_id' => $car->id, 'custom_name' => 'Második autó'])->assertRedirect();
    $this->assertDatabaseCount('garage_cars', 2);
    $this->put(route('garage.update', $garage), ['custom_name' => '<script>alert(1)</script>'])->assertRedirect();
    $this->get(route('garage.show', $garage))->assertOk()->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>', false);
});

test('a tuningterv menthető és visszatölthető, inkompatibilis alkatrész nem menthető', function () {
    [$user, $car, $garage] = prepareCarhub();
    $part = $car->compatibleParts()->firstOrFail();
    $this->actingAs($user);
    $data = ['name' => 'Utcai terv', 'level' => 'street', 'color_code' => '#256f82', 'quantities' => [$part->id => 2]];

    $this->post(route('configurations.store', $garage), $data)->assertRedirect(route('garage.show', $garage));
    $configuration = $garage->configurations()->firstOrFail();
    $this->assertDatabaseHas('configuration_parts', ['configuration_id' => $configuration->id, 'tuning_part_id' => $part->id, 'quantity' => 2]);
    $this->get(route('workshop.index', [$garage, 'configuration' => $configuration->id]))->assertOk()->assertSee('Utcai terv');
    $part->cars()->detach($car);
    $this->post(route('configurations.store', $garage), $data)->assertInvalid('quantities');
    $data['quantities'] = [$part->id => -1];
    $this->post(route('configurations.store', $garage), $data)->assertInvalid('quantities.'.$part->id);
});

test('a tracker megőrzi az eseményeket, tiltja a hibás sorrendet és külön összegzi a tényleges kiadást', function () {
    [$user, $car, $garage] = prepareCarhub();
    $part = $car->compatibleParts()->firstOrFail();
    $this->actingAs($user);
    $this->post(route('build.store', $garage), ['tuning_part_id' => $part->id, 'quantity' => 1])->assertRedirect();
    $build = $garage->buildParts()->firstOrFail();
    $data = ['step_type' => 'installed', 'event_date' => today()->toDateString(), 'cost_huf' => 0];
    $this->post(route('build.event', [$garage, $build]), $data)->assertInvalid('step_type');
    $data['step_type'] = 'purchased';
    $data['cost_huf'] = 55000;
    $this->post(route('build.event', [$garage, $build]), $data)->assertRedirect();
    $data['step_type'] = 'installed';
    $data['cost_huf'] = 5000;
    $this->post(route('build.event', [$garage, $build]), $data)->assertRedirect();
    $this->get(route('build.index', $garage))->assertOk()->assertSee('60 000 Ft')->assertSee('Beszerelt');
    $data['step_type'] = 'removed';
    $data['cost_huf'] = -1;
    $this->post(route('build.event', [$garage, $build]), $data)->assertInvalid('cost_huf');
    $this->assertDatabaseCount('build_steps', 3);
    $this->post(route('build.store', $garage), ['tuning_part_id' => $part->id, 'quantity' => 1])->assertInvalid('tuning_part_id');
});

test('a konfiguráció törlése nem törli a már rögzített buildeseményeket', function () {
    [$user, $car, $garage] = prepareCarhub();
    $configuration = $garage->configurations()->create(['name' => 'Terv']);
    $build = $garage->buildParts()->create(['tuning_part_id' => TuningPart::firstOrFail()->id, 'quantity' => 1]);
    $build->steps()->create(['step_type' => 'planned', 'event_date' => today(), 'cost_huf' => 0]);

    $this->actingAs($user)->delete(route('configurations.destroy', [$garage, $configuration]))->assertRedirect();
    $this->assertDatabaseMissing('configurations', ['id' => $configuration->id]);
    $this->assertDatabaseCount('build_steps', 1);
});

test('a fotók saját autóhoz kötöttek és a képfájllal együtt törlődnek', function () {
    Storage::fake('local');
    [$user, $car, $garage] = prepareCarhub();
    $photo = UploadedFile::fake()->createWithContent('car.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl6fH0AAAAASUVORK5CYII='));
    $this->actingAs($user)->post(route('images.store', $garage), ['photo' => $photo, 'caption' => 'Saját fotó', 'sort_order' => 1])->assertRedirect();
    $image = $garage->images()->firstOrFail();
    Storage::disk('local')->assertExists($image->image_path);
    $this->get(route('images.show', [$garage, $image]))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('images.show', [$garage, $image]))->assertNotFound();
    $this->actingAs($user)->post(route('images.store', $garage), ['photo' => UploadedFile::fake()->create('bad.svg', 10, 'image/svg+xml'), 'sort_order' => 0])->assertInvalid('photo');
    $this->delete(route('images.destroy', [$garage, $image]))->assertRedirect();
    Storage::disk('local')->assertMissing($image->image_path);
});

test('a nested route nem enged másik autó képéhez vagy konfigurációjához hozzáférni', function () {
    [$user, $car, $garage] = prepareCarhub();
    $other = $user->garageCars()->create(['car_id' => $car->id, 'custom_name' => 'Másik']);
    $image = $other->images()->create(['image_path' => 'missing.jpg']);
    $configuration = $other->configurations()->create(['name' => 'Másik terv']);

    $this->actingAs($user)->delete(route('images.destroy', [$garage, $image]))->assertNotFound();
    $this->delete(route('configurations.destroy', [$garage, $configuration]))->assertNotFound();
    $this->assertDatabaseHas('garage_car_images', ['id' => $image->id]);
    $this->assertDatabaseHas('configurations', ['id' => $configuration->id]);
});

test('az adminfunkciók elkülönülnek a normál fióktól', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('admin.index'))->assertForbidden();
    $this->post(route('admin.store', 'brands'), ['name' => 'Tiltott'])->assertForbidden();
    $user->is_admin = true;
    $user->save();
    $this->get(route('admin.index'))->assertOk();
    $this->post(route('admin.store', 'brands'), ['name' => 'Tesztmárka'])->assertRedirect();
    $this->assertDatabaseHas('brands', ['name' => 'Tesztmárka']);
});

test('az autó törlése eltávolítja a kapcsolódó terveket és eseményeket', function () {
    [$user, $car, $garage] = prepareCarhub();
    $garage->configurations()->create(['name' => 'Terv']);
    $build = $garage->buildParts()->create(['tuning_part_id' => TuningPart::firstOrFail()->id]);
    $build->steps()->create(['step_type' => 'planned', 'event_date' => today()]);

    $this->actingAs($user)->delete(route('garage.destroy', $garage))->assertRedirect(route('garage.index'));
    $this->assertDatabaseCount('garage_cars', 0);
    $this->assertDatabaseCount('configurations', 0);
    $this->assertDatabaseCount('build_steps', 0);
    $this->assertDatabaseHas('cars', ['id' => $car->id]);
});
