<?php

use App\Models\Category;
use App\Models\FreelancerProfile;
use App\Models\Order;
use App\Models\Place;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
});

it('blocks non admins from every admin endpoint', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/admin/users')->assertForbidden();
    $this->getJson('/api/admin/settings')->assertForbidden();
    $this->getJson('/api/admin/orders')->assertForbidden();
});

it('searches, filters, changes role, blocks, and deletes users', function () {
    $budi = User::factory()->create(['name' => 'Budi Santoso']);
    User::factory()->create(['name' => 'Siti', 'is_active' => false]);
    Sanctum::actingAs($this->admin);

    $this->getJson('/api/admin/users?q=Budi')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $budi->id);
    $this->getJson('/api/admin/users?status=blokir')->assertJsonCount(1, 'data');

    $this->patchJson("/api/admin/users/{$budi->id}", ['role' => 'admin'])->assertJsonPath('data.role', 'admin');
    $this->patchJson("/api/admin/users/{$budi->id}/active")->assertJsonPath('data.is_active', false);
    $this->patchJson("/api/admin/users/{$this->admin->id}/active")->assertStatus(422);

    $this->deleteJson("/api/admin/users/{$budi->id}")->assertNoContent();
    expect(User::query()->find($budi->id))->toBeNull();
});

it('keeps users that already have orders', function () {
    $customer = User::factory()->create();
    Order::query()->create([
        'customer_id' => $customer->id,
        'category_id' => Category::query()->create(['name' => 'Titip Beli', 'min_price' => 5000, 'is_active' => true])->id,
        'description' => 'Titip beli kopi.',
        'pickup_name' => 'Kantin',
        'pickup_lat' => -7.55,
        'pickup_lng' => 110.77,
        'dropoff_name' => 'Gedung J',
        'dropoff_lat' => -7.56,
        'dropoff_lng' => 110.77,
        'budget' => 10000,
        'platform_fee' => 2000,
        'status' => Order::STATUS_OPEN,
    ]);
    Sanctum::actingAs($this->admin);

    $this->deleteJson("/api/admin/users/{$customer->id}")->assertStatus(422);
});

it('approves, suspends, and rejects freelancer applications', function () {
    $approve = FreelancerProfile::query()->create(['user_id' => User::factory()->create()->id, 'bio' => 'a', 'status' => 'pending']);
    $reject = FreelancerProfile::query()->create(['user_id' => User::factory()->create()->id, 'bio' => 'b', 'status' => 'pending']);
    Sanctum::actingAs($this->admin);

    $this->getJson('/api/admin/verifications/counts')->assertJson(['pending' => 2, 'approved' => 0]);
    $this->patchJson("/api/admin/verifications/{$approve->id}", ['status' => 'approved'])->assertJsonPath('data.status', 'approved');
    $this->deleteJson("/api/admin/verifications/{$approve->id}")->assertStatus(422);

    $approve->update(['is_available' => true]);
    $this->patchJson("/api/admin/verifications/{$approve->id}", ['status' => 'suspended'])
        ->assertJsonPath('data.status', 'suspended')
        ->assertJsonPath('data.is_available', false);

    $this->deleteJson("/api/admin/verifications/{$reject->id}")->assertNoContent();
    expect(FreelancerProfile::query()->find($reject->id))->toBeNull();
});

it('manages public places without touching saved places', function () {
    $saved = Place::factory()->create();
    Sanctum::actingAs($this->admin);

    $id = $this->postJson('/api/admin/places', ['name' => 'Stasiun Purwosari', 'lat' => -7.56, 'lng' => 110.79])
        ->assertCreated()->assertJsonPath('data.is_public', true)->json('data.id');

    $this->putJson("/api/admin/places/{$id}", ['name' => 'Stasiun Solo Balapan', 'lat' => -7.56, 'lng' => 110.82])
        ->assertJsonPath('data.name', 'Stasiun Solo Balapan');
    $this->getJson('/api/admin/places')->assertJsonCount(1, 'data');
    $this->deleteJson("/api/admin/places/{$saved->id}")->assertNotFound();
    $this->deleteJson("/api/admin/places/{$id}")->assertNoContent();
});

it('reads and validates system settings', function () {
    Sanctum::actingAs($this->admin);

    $this->getJson('/api/admin/settings')->assertJsonFragment(['key' => 'platform_fee', 'value' => 2000]);

    $payload = ['platform_fee' => 2500, 'max_active_jobs' => 4, 'tier_1_max' => 6, 'tier_2_max' => 5, 'nego_timeout_minutes' => 45];
    $this->putJson('/api/admin/settings', $payload)->assertJsonValidationErrors('tier_2_max');

    $this->putJson('/api/admin/settings', ['tier_2_max' => 8] + $payload)
        ->assertOk()
        ->assertJsonFragment(['key' => 'platform_fee', 'value' => 2500]);
});
