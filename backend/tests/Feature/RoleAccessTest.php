<?php

use App\Models\Category;
use App\Models\FreelancerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function freelancerWithStatus(string $status): User
{
    $user = User::factory()->create();
    FreelancerProfile::query()->create(['user_id' => $user->id, 'bio' => 'Siap bantu', 'status' => $status]);

    return $user;
}

function orderPayload(): array
{
    return [
        'category_id' => Category::query()->create(['name' => 'Titip Beli', 'min_price' => 5000, 'is_active' => true])->id,
        'description' => 'Titip beli nasi ayam.',
        'pickup_name' => 'Kantin',
        'pickup_lat' => -7.5567,
        'pickup_lng' => 110.7712,
        'dropoff_name' => 'Gedung J',
        'dropoff_lat' => -7.5579,
        'dropoff_lng' => 110.772,
        'budget' => 12000,
    ];
}

it('keeps approved freelancers out of customer features', function () {
    Sanctum::actingAs(freelancerWithStatus(FreelancerProfile::STATUS_APPROVED));

    $this->postJson('/api/orders', orderPayload())->assertForbidden();
    $this->getJson('/api/places')->assertForbidden();
    $this->postJson('/api/places', ['name' => 'Kos', 'lat' => -7.55, 'lng' => 110.77])->assertForbidden();
    $this->postJson('/api/freelancer/profile')->assertForbidden();
    $this->getJson('/api/admin/users')->assertForbidden();

    $this->getJson('/api/freelancer/dashboard')->assertOk();
});

it('keeps admins out of customer and freelancer features', function () {
    Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

    $this->postJson('/api/orders', orderPayload())->assertForbidden();
    $this->getJson('/api/places')->assertForbidden();
    $this->getJson('/api/freelancer/dashboard')->assertForbidden();

    $this->getJson('/api/admin/users')->assertOk();
});

it('treats customers and not yet approved freelancers as customers only', function (?string $status) {
    $user = $status ? freelancerWithStatus($status) : User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/orders', orderPayload())->assertCreated();
    $this->getJson('/api/places')->assertOk();
    $this->getJson('/api/freelancer/dashboard')->assertForbidden();
    $this->getJson('/api/admin/users')->assertForbidden();
})->with([
    'customer' => [null],
    'freelancer pending' => [FreelancerProfile::STATUS_PENDING],
    'freelancer ditangguhkan' => [FreelancerProfile::STATUS_SUSPENDED],
]);
