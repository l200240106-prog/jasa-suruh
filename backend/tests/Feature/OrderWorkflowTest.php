<?php

use App\Models\Category;
use App\Models\FreelancerProfile;
use App\Models\Message;
use App\Models\Negotiation;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function setupMarketplaceFixtures(): array
{
    Setting::query()->create(['key' => 'platform_fee', 'value' => '2500']);
    Setting::query()->create(['key' => 'nego_timeout_minutes', 'value' => '60']);

    $category = Category::query()->create([
        'name' => 'Titip Beli',
        'min_price' => 5000,
        'is_active' => true,
    ]);

    $admin = User::factory()->create([
        'nim' => 'L200240001',
        'role' => 'admin',
    ]);

    $customer = User::factory()->create([
        'nim' => 'L200240105',
        'role' => 'user',
    ]);

    $otherCustomer = User::factory()->create([
        'nim' => 'L200240199',
        'role' => 'user',
    ]);

    $freelancerUserOne = User::factory()->create(['nim' => 'L200240201']);
    $freelancerOne = FreelancerProfile::query()->create([
        'user_id' => $freelancerUserOne->id,
        'bio' => 'Siap titip beli sekitar kampus',
        'status' => FreelancerProfile::STATUS_APPROVED,
        'is_available' => true,
    ]);

    $freelancerUserTwo = User::factory()->create(['nim' => 'L200240202']);
    $freelancerTwo = FreelancerProfile::query()->create([
        'user_id' => $freelancerUserTwo->id,
        'bio' => 'Cepat dan aman',
        'status' => FreelancerProfile::STATUS_APPROVED,
        'is_available' => true,
    ]);

    return compact('category', 'admin', 'customer', 'otherCustomer', 'freelancerUserOne', 'freelancerOne', 'freelancerUserTwo', 'freelancerTwo');
}

function validOrderPayload(int $categoryId, array $overrides = []): array
{
    return array_merge([
        'category_id' => $categoryId,
        'description' => 'Titip beli nasi ayam geprek level 2 di kantin.',
        'pickup_name' => 'Kantin Teknik',
        'pickup_lat' => -7.5567000,
        'pickup_lng' => 110.7712000,
        'dropoff_name' => 'Gedung FKI',
        'dropoff_lat' => -7.5579000,
        'dropoff_lng' => 110.7720000,
        'budget' => 12000,
    ], $overrides);
}

it('allows customer to create, read, update while open, and cancel an order', function () {
    $fx = setupMarketplaceFixtures();
    Sanctum::actingAs($fx['customer']);

    $created = $this->postJson('/api/orders', validOrderPayload($fx['category']->id))
        ->assertCreated()
        ->assertJsonPath('data.status', 'open')
        ->assertJsonPath('data.platform_fee', 2500)
        ->json('data');

    expect((float) $created['distance_km'])->toBeGreaterThan(0);

    $this->getJson('/api/orders')
        ->assertOk()
        ->assertJsonPath('total', 1);

    $this->putJson("/api/orders/{$created['id']}", ['budget' => 15000])
        ->assertOk()
        ->assertJsonPath('data.budget', 15000);

    // Budget below min_price must fail
    $this->postJson('/api/orders', validOrderPayload($fx['category']->id, ['budget' => 2000]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['budget']);

    // Cancel order
    $this->deleteJson("/api/orders/{$created['id']}")
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled');
});

it('handles full negotiation, locking agreed_price, status progression, and review rating calculation', function () {
    $fx = setupMarketplaceFixtures();

    // 1. Customer creates order
    Sanctum::actingAs($fx['customer']);
    $order = $this->postJson('/api/orders', validOrderPayload($fx['category']->id))
        ->assertCreated()
        ->json('data');

    // 2. Customer opens two negotiations
    $negoOne = $this->postJson("/api/orders/{$order['id']}/negotiations", [
        'freelancer_profile_id' => $fx['freelancerOne']->id,
        'body' => 'Halo kak, bisa bantu?',
    ])->assertCreated()->json('data');

    $negoTwo = $this->postJson("/api/orders/{$order['id']}/negotiations", [
        'freelancer_profile_id' => $fx['freelancerTwo']->id,
    ])->assertCreated()->json('data');

    expect(Order::query()->find($order['id'])->status)->toBe(Order::STATUS_NEGOTIATING);

    // Cannot edit order after negotiation begins
    $this->putJson("/api/orders/{$order['id']}", ['budget' => 20000])
        ->assertUnprocessable();

    // 3. Freelancer 1 sends offer below min_price -> rejected
    Sanctum::actingAs($fx['freelancerUserOne']);
    $this->postJson("/api/negotiations/{$negoOne['id']}/messages", [
        'type' => 'offer',
        'offer_amount' => 3000,
    ])->assertUnprocessable();

    // 4. Freelancer 1 sends valid offer
    $this->postJson("/api/negotiations/{$negoOne['id']}/messages", [
        'type' => 'offer',
        'body' => 'Saya sanggup Rp10.000',
        'offer_amount' => 10000,
    ])->assertCreated();

    // Freelancer cannot accept own offer
    $this->postJson("/api/negotiations/{$negoOne['id']}/accept")
        ->assertUnprocessable();

    // 5. Customer accepts offer -> locks agreed_price & starts job & closes competing negotiation
    Sanctum::actingAs($fx['customer']);
    $this->postJson("/api/negotiations/{$negoOne['id']}/accept")
        ->assertOk()
        ->assertJsonPath('data.status', 'agreed')
        ->assertJsonPath('data.agreed_price', 10000)
        ->assertJsonPath('data.order.status', 'in_progress')
        ->assertJsonPath('data.order.agreed_price', 10000)
        ->assertJsonPath('data.order.freelancer_profile_id', $fx['freelancerOne']->id);

    expect(Negotiation::query()->find($negoTwo['id'])->status)->toBe(Negotiation::STATUS_FAILED);

    // 6. Freelancer cannot skip straight to completed
    Sanctum::actingAs($fx['freelancerUserOne']);
    $this->patchJson("/api/freelancer/orders/{$order['id']}/status", ['status' => 'completed'])
        ->assertUnprocessable();

    // Freelancer progresses in_progress -> delivering -> completed
    $this->patchJson("/api/freelancer/orders/{$order['id']}/status", ['status' => 'delivering'])
        ->assertOk()
        ->assertJsonPath('data.status', 'delivering');

    $this->patchJson("/api/freelancer/orders/{$order['id']}/status", ['status' => 'completed'])
        ->assertOk()
        ->assertJsonPath('data.status', 'completed');

    expect($fx['freelancerOne']->fresh()->completed_count)->toBe(1);

    // Dashboard reflects earnings
    $this->getJson('/api/freelancer/dashboard')
        ->assertOk()
        ->assertJsonPath('data.stats.completed_jobs_count', 1)
        ->assertJsonPath('data.stats.total_earnings', 10000)
        ->assertJsonPath('data.stats.net_earnings', 7500);

    // 7. Customer creates review once, updates it, then deletes it
    Sanctum::actingAs($fx['customer']);
    $review = $this->postJson("/api/orders/{$order['id']}/review", [
        'rating' => 5,
        'comment' => 'Mantap dan cepat!',
    ])->assertCreated()->json('data');

    expect((float) $fx['freelancerOne']->fresh()->rating_avg)->toBe(5.0);
    expect($fx['freelancerOne']->fresh()->rating_count)->toBe(1);

    // Duplicate review is blocked
    $this->postJson("/api/orders/{$order['id']}/review", ['rating' => 4])
        ->assertUnprocessable();

    // Update recalculates rating
    $this->putJson("/api/reviews/{$review['id']}", ['rating' => 3])
        ->assertOk();
    expect((float) $fx['freelancerOne']->fresh()->rating_avg)->toBe(3.0);

    // Delete resets rating
    $this->deleteJson("/api/reviews/{$review['id']}")
        ->assertOk();
    expect((float) $fx['freelancerOne']->fresh()->rating_avg)->toBe(0.0);
    expect($fx['freelancerOne']->fresh()->rating_count)->toBe(0);
});

it('expires timed out negotiations and reverts order status to open', function () {
    $fx = setupMarketplaceFixtures();

    Sanctum::actingAs($fx['customer']);
    $order = $this->postJson('/api/orders', validOrderPayload($fx['category']->id))
        ->assertCreated()
        ->json('data');

    $nego = $this->postJson("/api/orders/{$order['id']}/negotiations", [
        'freelancer_profile_id' => $fx['freelancerOne']->id,
    ])->assertCreated()->json('data');

    Negotiation::query()->whereKey($nego['id'])->update([
        'updated_at' => now()->subMinutes(120),
    ]);

    $this->getJson("/api/negotiations/{$nego['id']}")
        ->assertOk()
        ->assertJsonPath('data.status', 'failed');

    expect(Order::query()->find($order['id'])->status)->toBe(Order::STATUS_OPEN);
});

it('enforces admin-only order supervision and chat inspection', function () {
    $fx = setupMarketplaceFixtures();

    Sanctum::actingAs($fx['customer']);
    $order = $this->postJson('/api/orders', validOrderPayload($fx['category']->id))
        ->assertCreated()
        ->json('data');

    $nego = $this->postJson("/api/orders/{$order['id']}/negotiations", [
        'freelancer_profile_id' => $fx['freelancerOne']->id,
        'body' => 'Pesan untuk dipantau admin',
    ])->assertCreated()->json('data');

    // Non-admin rejected
    $this->getJson('/api/admin/orders')->assertForbidden();
    $this->postJson("/api/admin/orders/{$order['id']}/cancel")->assertForbidden();

    // Admin can list, inspect chat messages, and cancel
    Sanctum::actingAs($fx['admin']);
    $this->getJson('/api/admin/orders?status=negotiating')
        ->assertOk()
        ->assertJsonPath('summary.negotiating', 1)
        ->assertJsonPath('data.0.id', $order['id']);

    $this->getJson("/api/admin/orders/{$order['id']}")
        ->assertOk()
        ->assertJsonPath('data.negotiations.0.messages.0.body', 'Pesan untuk dipantau admin');

    $this->postJson("/api/admin/orders/{$order['id']}/cancel")
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled');

    expect(Negotiation::query()->find($nego['id'])->status)->toBe(Negotiation::STATUS_FAILED);
});

function createFreelancerJob(array $fx, FreelancerProfile $freelancer, string $status, array $overrides = []): Order
{
    return Order::query()->create(array_merge(validOrderPayload($fx['category']->id), [
        'customer_id' => $fx['otherCustomer']->id,
        'freelancer_profile_id' => $freelancer->id,
        'distance_km' => 0.2,
        'platform_fee' => 2500,
        'agreed_price' => 12000,
        'status' => $status,
    ], $overrides));
}

it('blocks new negotiations and agreements once a freelancer reaches the active job limit', function () {
    $fx = setupMarketplaceFixtures();
    Setting::query()->create(['key' => 'max_active_jobs', 'value' => '2']);
    createFreelancerJob($fx, $fx['freelancerOne'], Order::STATUS_IN_PROGRESS);

    Sanctum::actingAs($fx['customer']);
    $orderId = $this->postJson('/api/orders', validOrderPayload($fx['category']->id))->assertCreated()->json('data.id');
    $negoId = $this->postJson("/api/orders/{$orderId}/negotiations", [
        'freelancer_profile_id' => $fx['freelancerOne']->id,
        'offer_amount' => 10000,
    ])->assertCreated()->json('data.id');

    // Kuota terisi setelah negosiasi dimulai
    $second = createFreelancerJob($fx, $fx['freelancerOne'], Order::STATUS_DELIVERING);

    Sanctum::actingAs($fx['freelancerUserOne']);
    $this->postJson("/api/negotiations/{$negoId}/accept")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('freelancer_profile_id');
    expect(Order::query()->find($orderId)->status)->toBe(Order::STATUS_NEGOTIATING);

    Sanctum::actingAs($fx['customer']);
    $otherOrderId = $this->postJson('/api/orders', validOrderPayload($fx['category']->id))->json('data.id');
    $this->postJson("/api/orders/{$otherOrderId}/negotiations", [
        'freelancer_profile_id' => $fx['freelancerOne']->id,
    ])->assertUnprocessable();

    // Pekerjaan yang selesai membebaskan kuota
    $second->update(['status' => Order::STATUS_COMPLETED, 'completed_at' => now()]);
    Sanctum::actingAs($fx['freelancerUserOne']);
    $this->postJson("/api/negotiations/{$negoId}/accept")->assertOk();
});

it('ranks freelancers by availability, capacity, and monthly job tier', function () {
    $fx = setupMarketplaceFixtures();
    Setting::query()->create(['key' => 'max_active_jobs', 'value' => '1']);
    Setting::query()->create(['key' => 'tier_1_max', 'value' => '1']);
    Setting::query()->create(['key' => 'tier_2_max', 'value' => '2']);
    [$one, $two] = [$fx['freelancerOne'], $fx['freelancerTwo']];

    // Rating tertinggi tetap kalah dari yang lebih sepi; job bulan lalu tidak dihitung
    $one->update(['rating_avg' => 5, 'rating_count' => 3]);
    foreach (range(1, 2) as $ignored) {
        createFreelancerJob($fx, $one, Order::STATUS_COMPLETED, ['completed_at' => now()]);
        createFreelancerJob($fx, $two, Order::STATUS_COMPLETED, ['completed_at' => now()->subMonthsNoOverflow(2)]);
    }

    Sanctum::actingAs($fx['customer']);
    $this->getJson('/api/freelancers')
        ->assertOk()
        ->assertJsonPath('data.0.id', $two->id)
        ->assertJsonPath('data.0.priority_tier', 1)
        ->assertJsonPath('data.1.priority_tier', 2);

    // Yang sudah penuh turun ke bawah
    createFreelancerJob($fx, $two, Order::STATUS_IN_PROGRESS);
    $this->getJson('/api/freelancers')
        ->assertJsonPath('data.0.id', $one->id)
        ->assertJsonPath('data.1.is_full', true);
});
