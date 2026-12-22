<?php

use App\Models\FreelancerProfile;
use App\Models\Place;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
});

it('returns map markers for places and available freelancers only', function () {
    $user = User::factory()->create();
    Place::factory()->public()->create(['name' => 'UMS Kampus 1']);
    Place::factory()->create(['user_id' => $user->id, 'name' => 'Kos Saya']);
    Place::factory()->create(['name' => 'Kos Orang Lain']);

    $ready = FreelancerProfile::query()->create([
        'user_id' => User::factory()->create(['name' => 'Andi'])->id,
        'status' => FreelancerProfile::STATUS_APPROVED,
        'is_available' => true,
        'lat' => -7.5567,
        'lng' => 110.7712,
        'position_name' => 'Gedung J',
    ]);
    FreelancerProfile::query()->create([
        'user_id' => User::factory()->create()->id,
        'status' => FreelancerProfile::STATUS_APPROVED,
        'is_available' => false,
        'lat' => -7.55,
        'lng' => 110.77,
    ]);
    FreelancerProfile::query()->create([
        'user_id' => User::factory()->create(['is_active' => false])->id,
        'status' => FreelancerProfile::STATUS_APPROVED,
        'is_available' => true,
        'lat' => -7.55,
        'lng' => 110.77,
    ]);
    Sanctum::actingAs($user);

    $this->getJson('/api/map/markers')
        ->assertOk()
        ->assertJsonCount(1, 'public_places')
        ->assertJsonPath('saved_places.0.name', 'Kos Saya')
        ->assertJsonCount(1, 'saved_places')
        ->assertJsonCount(1, 'freelancers')
        ->assertJsonPath('freelancers.0.id', $ready->id)
        ->assertJsonPath('freelancers.0.name', 'Andi')
        ->assertJsonPath('freelancers.0.lat', -7.5567);
});

it('searches addresses through Nominatim and caches the answer', function () {
    Http::fake([
        'nominatim.openstreetmap.org/search*' => Http::response([
            ['name' => 'Stasiun Purwosari', 'display_name' => 'Stasiun Purwosari, Jalan Slamet Riyadi, Surakarta', 'lat' => '-7.5636', 'lon' => '110.7966'],
        ]),
    ]);
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/map/search?q=stasiun purwosari')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Stasiun Purwosari')
        ->assertJsonPath('data.0.lat', -7.5636)
        ->assertJsonPath('data.0.lng', 110.7966);
    $this->getJson('/api/map/search?q=Stasiun Purwosari')->assertOk();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request['countrycodes'] === 'id'
        && str_starts_with($request->header('User-Agent')[0], 'Taskora'));

    $this->getJson('/api/map/search?q=ab')->assertJsonValidationErrors('q');
});

it('names a coordinate with reverse geocoding', function () {
    Http::fake([
        'nominatim.openstreetmap.org/reverse*' => Http::response([
            'name' => '', 'display_name' => 'Gedung J, Jalan A. Yani, Pabelan', 'lat' => '-7.5567', 'lon' => '110.7712',
        ]),
    ]);
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/map/reverse?lat=-7.5567&lng=110.7712')
        ->assertOk()
        ->assertJsonPath('data.name', 'Gedung J')
        ->assertJsonPath('data.address', 'Gedung J, Jalan A. Yani, Pabelan');

    $this->getJson('/api/map/reverse?lat=100&lng=0')->assertJsonValidationErrors('lat');
});

it('reports when the map service is down without caching the failure', function () {
    Http::fakeSequence('nominatim.openstreetmap.org/*')
        ->pushStatus(500)
        ->push([['name' => 'UMS', 'display_name' => 'UMS, Pabelan', 'lat' => '-7.55', 'lon' => '110.77']]);
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/map/search?q=ums kampus')->assertStatus(503);
    $this->getJson('/api/map/search?q=ums kampus')->assertOk()->assertJsonPath('data.0.name', 'UMS');
});

it('requires login for map endpoints', function () {
    $this->getJson('/api/map/markers')->assertUnauthorized();
    $this->getJson('/api/map/search?q=ums')->assertUnauthorized();
});
