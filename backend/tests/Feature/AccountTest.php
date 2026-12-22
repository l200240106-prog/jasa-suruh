<?php

use App\Models\FreelancerProfile;
use App\Models\Place;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withHeader('Referer', 'http://localhost:5173');
});

it('registers with email, logs out, and logs back in with email', function () {
    $this->postJson('/api/register', [
        'name' => 'Nadia Putri',
        'email' => 'nadia@student.ums.ac.id',
        'phone' => '081234567890',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ])->assertCreated()
        ->assertJsonPath('user.email', 'nadia@student.ums.ac.id')
        ->assertJsonPath('user.role', 'user');

    $this->getJson('/api/me')->assertJsonPath('user.name', 'Nadia Putri');

    $this->postJson('/api/logout')->assertOk();
    app('auth')->forgetGuards();
    $this->getJson('/api/me')->assertJsonPath('user', null);

    $this->postJson('/api/login', ['email' => 'nadia@student.ums.ac.id', 'password' => 'salah'])
        ->assertJsonValidationErrors('email');

    $this->postJson('/api/login', ['email' => 'nadia@student.ums.ac.id', 'password' => 'rahasia123'])
        ->assertOk()
        ->assertJsonPath('user.email', 'nadia@student.ums.ac.id')
        ->assertJsonPath('settings.platform_fee', 2000);
});

it('refuses login for a blocked account and ends the session of a user blocked later', function () {
    $blocked = User::factory()->create(['is_active' => false]);

    $this->postJson('/api/login', ['email' => $blocked->email, 'password' => 'password'])
        ->assertJsonValidationErrors(['email' => 'Akun Anda diblokir oleh admin.']);

    Sanctum::actingAs($blocked);
    $this->getJson('/api/places')->assertUnauthorized();
});

it('updates the profile with a photo and changes the password', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->post('/api/profile', [
        'name' => 'Nama Baru',
        'phone' => '089999',
        'photo' => UploadedFile::fake()->image('foto.jpg'),
    ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('data.name', 'Nama Baru');

    Storage::disk('public')->assertExists($user->refresh()->photo);

    $this->putJson('/api/profile/password', [
        'current_password' => 'keliru',
        'password' => 'barubaru1',
        'password_confirmation' => 'barubaru1',
    ])->assertJsonValidationErrors('current_password');

    $this->putJson('/api/profile/password', [
        'current_password' => 'password',
        'password' => 'barubaru1',
        'password_confirmation' => 'barubaru1',
    ])->assertOk();

    expect(Hash::check('barubaru1', $user->refresh()->password))->toBeTrue();
});

it('lets a user manage only their own saved places and list public places', function () {
    $user = User::factory()->create();
    $otherPlace = Place::factory()->create();
    Place::factory()->public()->create(['name' => 'UMS Kampus 1']);
    Sanctum::actingAs($user);

    $id = $this->postJson('/api/places', ['name' => 'Kos', 'lat' => -7.55, 'lng' => 110.77])
        ->assertCreated()->json('data.id');

    $this->putJson("/api/places/{$id}", ['name' => 'Kos Baru', 'lat' => -7.55, 'lng' => 110.77])
        ->assertOk()->assertJsonPath('data.name', 'Kos Baru');
    $this->getJson('/api/places')->assertJsonCount(1, 'data');
    $this->getJson('/api/places/public')->assertJsonPath('data.0.name', 'UMS Kampus 1');

    $this->putJson("/api/places/{$otherPlace->id}", ['name' => 'X', 'lat' => 0, 'lng' => 0])->assertForbidden();
    $this->deleteJson("/api/places/{$otherPlace->id}")->assertForbidden();
    $this->deleteJson("/api/places/{$id}")->assertNoContent();
});

it('registers a pending freelancer who can toggle availability only after approval', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->post('/api/freelancer/profile', [
        'bio' => 'Siap bantu titip beli dan antar barang di sekitar kampus.',
        'photo' => UploadedFile::fake()->image('wajah.jpg'),
    ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.status', 'pending');

    $this->post('/api/freelancer/profile', [], ['Accept' => 'application/json'])->assertStatus(422);
    $this->putJson('/api/freelancer/availability', ['is_available' => true])->assertForbidden();

    $user->freelancerProfile()->update(['status' => FreelancerProfile::STATUS_APPROVED]);
    Sanctum::actingAs($user->refresh());

    $this->putJson('/api/freelancer/availability', ['is_available' => true])
        ->assertJsonValidationErrors('position_name');

    $this->putJson('/api/freelancer/availability', [
        'is_available' => true,
        'position_name' => 'UMS Kampus 1',
        'lat' => -7.5575,
        'lng' => 110.771,
    ])->assertOk()->assertJsonPath('data.is_available', true);
});
