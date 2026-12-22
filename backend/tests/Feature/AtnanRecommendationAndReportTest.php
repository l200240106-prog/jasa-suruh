<?php

use App\Models\Category;
use App\Models\FreelancerCategory;
use App\Models\FreelancerProfile;
use App\Models\Order;
use App\Models\OrderRecommendation;
use App\Models\Portfolio;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function seedCompletedJobs(FreelancerProfile $profile, Category $category, User $customer, int $count, ?Carbon $completedAt = null): void
{
    $when = $completedAt ?? now()->subDays(5);

    for ($i = 0; $i < $count; $i++) {
        Order::query()->create([
            'customer_id' => $customer->id,
            'category_id' => $category->id,
            'freelancer_profile_id' => $profile->id,
            'description' => "Job selesai {$i}",
            'pickup_name' => 'Kampus 1',
            'pickup_lat' => -7.556,
            'pickup_lng' => 110.771,
            'dropoff_name' => 'Gedung FKI',
            'dropoff_lat' => -7.557,
            'dropoff_lng' => 110.772,
            'distance_km' => 0.2,
            'agreed_price' => 10000,
            'platform_fee' => 2000,
            'status' => Order::STATUS_COMPLETED,
            'started_at' => $when->copy()->subHour(),
            'completed_at' => $when,
        ]);
    }
}

function makeFreelancerWithSkill(string $nim, string $name, ?Category $category, array $profileAttrs = [], int $startPrice = 8000): FreelancerProfile
{
    $user = User::factory()->create(['nim' => $nim, 'name' => $name, 'prodi' => 'Informatika', 'phone' => '08123456789']);
    $profile = FreelancerProfile::query()->create(array_merge([
        'user_id' => $user->id,
        'bio' => "Bio {$name}",
        'status' => FreelancerProfile::STATUS_APPROVED,
        'is_available' => true,
        'position_name' => 'Kampus UMS',
        'rating_avg' => 4.8,
        'rating_count' => 2,
        'completed_count' => 0,
    ], $profileAttrs));

    if ($category) {
        FreelancerCategory::query()->create([
            'freelancer_profile_id' => $profile->id,
            'category_id' => $category->id,
            'start_price' => $startPrice,
            'experience' => 'Berpengalaman',
        ]);
    }

    return $profile;
}

it('serves public freelancer profile without exposing email or phone and hides unapproved profiles', function () {
    $cat = Category::query()->create(['name' => 'Desain', 'min_price' => 10000, 'is_active' => true]);
    $customer = User::factory()->create(['nim' => 'L200240101']);
    $admin = User::factory()->create(['nim' => 'L200240001', 'role' => 'admin']);

    $approved = makeFreelancerWithSkill('L200240201', 'Andi Publik', $cat, ['bio' => 'Ahli desain poster'], 15000);
    Portfolio::query()->create([
        'freelancer_profile_id' => $approved->id,
        'category_id' => $cat->id,
        'title' => 'Poster Acara',
        'description' => 'Desain acara kampus',
        'image_path' => 'portfolios/demo.png',
        'link_url' => 'https://example.com/demo',
    ]);

    $completedOrder = Order::query()->create([
        'customer_id' => $customer->id,
        'category_id' => $cat->id,
        'freelancer_profile_id' => $approved->id,
        'description' => 'Desain banner',
        'pickup_name' => 'Online',
        'pickup_lat' => -7.556,
        'pickup_lng' => 110.771,
        'dropoff_name' => 'Online',
        'dropoff_lat' => -7.556,
        'dropoff_lng' => 110.771,
        'distance_km' => 0,
        'agreed_price' => 15000,
        'platform_fee' => 2000,
        'status' => Order::STATUS_COMPLETED,
        'completed_at' => now()->subDay(),
    ]);
    Review::query()->create([
        'order_id' => $completedOrder->id,
        'freelancer_profile_id' => $approved->id,
        'customer_id' => $customer->id,
        'rating' => 5,
        'comment' => 'Rapi dan cepat!',
    ]);

    $pending = makeFreelancerWithSkill('L200240202', 'Calon Pending', $cat, [
        'status' => FreelancerProfile::STATUS_PENDING,
    ]);

    // Guest can read approved public profile without private contact fields
    $res = $this->getJson("/api/freelancers/{$approved->id}")
        ->assertOk()
        ->assertJsonPath('data.user.name', 'Andi Publik')
        ->assertJsonCount(1, 'data.skills')
        ->assertJsonCount(1, 'data.portfolios')
        ->assertJsonCount(1, 'data.reviews');

    expect($res->json('data.user'))->not->toHaveKey('email')
        ->and($res->json('data.user'))->not->toHaveKey('phone');

    // Pending profile hidden from guest & other customer
    $this->getJson("/api/freelancers/{$pending->id}")->assertNotFound();
    Sanctum::actingAs($customer);
    $this->getJson("/api/freelancers/{$pending->id}")->assertNotFound();

    // Admin can still view pending profile
    Sanctum::actingAs($admin);
    $this->getJson("/api/freelancers/{$pending->id}")->assertOk();
});

it('generates top 5 workload-balanced recommendations, handles skip, refresh, category change, and marks chosen on negotiation', function () {
    Setting::query()->create(['key' => 'max_active_jobs', 'value' => '2']);
    Setting::query()->create(['key' => 'tier_1_max', 'value' => '2']);
    Setting::query()->create(['key' => 'tier_2_max', 'value' => '5']);

    $catA = Category::query()->create(['name' => 'Titip Beli', 'min_price' => 5000, 'is_active' => true]);
    $catB = Category::query()->create(['name' => 'Les Privat', 'min_price' => 20000, 'is_active' => true]);

    $customer = User::factory()->create(['nim' => 'L200240100']);
    $otherCustomer = User::factory()->create(['nim' => 'L200240199']);
    $historyCustomer = User::factory()->create(['nim' => 'L200240198']);

    // 7 eligible freelancers for Cat A with varied 30-day completed loads
    $fZeroA = makeFreelancerWithSkill('L200240301', 'Zero A', $catA, [], 6000);
    $fZeroB = makeFreelancerWithSkill('L200240302', 'Zero B', $catA, [], 6500);
    $fOne = makeFreelancerWithSkill('L200240303', 'One Job', $catA, [], 7000);
    $fTwo = makeFreelancerWithSkill('L200240304', 'Two Jobs', $catA, [], 7500);
    $fFour = makeFreelancerWithSkill('L200240305', 'Four Jobs', $catA, [], 8000);
    $fSix = makeFreelancerWithSkill('L200240306', 'Six Jobs', $catA, [], 8500);
    $fEight = makeFreelancerWithSkill('L200240307', 'Eight Jobs', $catA, [], 9000);

    seedCompletedJobs($fOne, $catA, $historyCustomer, 1);
    seedCompletedJobs($fTwo, $catA, $historyCustomer, 2);
    seedCompletedJobs($fFour, $catA, $historyCustomer, 4);
    seedCompletedJobs($fSix, $catA, $historyCustomer, 6);
    seedCompletedJobs($fEight, $catA, $historyCustomer, 8);
    // Older than 30 days should not increase 30-day load_count
    seedCompletedJobs($fZeroA, $catA, $historyCustomer, 5, now()->subDays(45));

    // Ineligible freelancers for Cat A
    $fOffline = makeFreelancerWithSkill('L200240308', 'Offline', $catA, ['is_available' => false]);
    $fPending = makeFreelancerWithSkill('L200240309', 'Pending', $catA, ['status' => FreelancerProfile::STATUS_PENDING]);
    $fFull = makeFreelancerWithSkill('L200240310', 'Full Active', $catA);
    for ($i = 0; $i < 2; $i++) {
        Order::query()->create([
            'customer_id' => $historyCustomer->id,
            'category_id' => $catA->id,
            'freelancer_profile_id' => $fFull->id,
            'description' => "Active job {$i}",
            'pickup_name' => 'A',
            'pickup_lat' => -7.556,
            'pickup_lng' => 110.771,
            'dropoff_name' => 'B',
            'dropoff_lat' => -7.557,
            'dropoff_lng' => 110.772,
            'distance_km' => 0.1,
            'platform_fee' => 2000,
            'status' => Order::STATUS_IN_PROGRESS,
            'started_at' => now()->subHour(),
        ]);
    }
    $fCatB = makeFreelancerWithSkill('L200240311', 'Tutor Cat B', $catB, [], 25000);

    Sanctum::actingAs($customer);
    $orderRes = $this->postJson('/api/orders', [
        'category_id' => $catA->id,
        'description' => 'Titip beli makan siang di kantin kampus.',
        'pickup_name' => 'Kantin',
        'pickup_lat' => -7.556,
        'pickup_lng' => 110.771,
        'dropoff_name' => 'Gedung FKI',
        'dropoff_lat' => -7.557,
        'dropoff_lng' => 110.772,
        'budget' => 10000,
    ])->assertCreated();

    $orderId = $orderRes->json('data.id');

    // Non-owner cannot view recommendations
    Sanctum::actingAs($otherCustomer);
    $this->getJson("/api/orders/{$orderId}/recommendations")->assertForbidden();

    Sanctum::actingAs($customer);
    $recRes = $this->getJson("/api/orders/{$orderId}/recommendations")
        ->assertOk()
        ->assertJsonCount(5, 'data.recommendations')
        ->assertJsonCount(2, 'data.other_freelancers');

    $recs = collect($recRes->json('data.recommendations'));
    $recIds = $recs->pluck('freelancer_profile_id')->all();

    // Ranks 1-2 must be the two 0-load freelancers (tier 0)
    expect($recs->slice(0, 2)->pluck('priority_tier')->all())->toBe([0, 0])
        ->and(collect($recs->slice(0, 2)->pluck('freelancer_profile_id'))->sort()->values()->all())
        ->toBe(collect([$fZeroA->id, $fZeroB->id])->sort()->values()->all());

    // Ranks 3-4 must be tier 1 (1 and 2 jobs)
    expect($recs->slice(2, 2)->pluck('priority_tier')->all())->toBe([1, 1]);

    // Rank 5 must be tier 2 (4 jobs)
    expect($recs[4]['freelancer_profile_id'])->toBe($fFour->id)
        ->and($recs[4]['priority_tier'])->toBe(2);

    // Must exclude ineligible profiles
    expect($recIds)->not->toContain($fOffline->id)
        ->and($recIds)->not->toContain($fPending->id)
        ->and($recIds)->not->toContain($fFull->id)
        ->and($recIds)->not->toContain($fCatB->id);

    // Skip rank 1 recommendation
    $firstRecId = $recs[0]['id'];
    $skippedFreelancerId = $recs[0]['freelancer_profile_id'];
    $this->patchJson("/api/orders/{$orderId}/recommendations/{$firstRecId}/skip")
        ->assertOk()
        ->assertJsonPath('data.status', OrderRecommendation::STATUS_SKIPPED);

    // Refresh excludes previously skipped candidate when >5 eligible exist
    $refreshed = $this->postJson("/api/orders/{$orderId}/recommendations/refresh")
        ->assertOk()
        ->assertJsonCount(5, 'data.recommendations');
    expect(collect($refreshed->json('data.recommendations'))->pluck('freelancer_profile_id')->all())
        ->not->toContain($skippedFreelancerId);

    // Updating order category regenerates recommendations for Category B
    $this->putJson("/api/orders/{$orderId}", [
        'category_id' => $catB->id,
        'budget' => 25000,
    ])->assertOk();

    $catBRecs = $this->getJson("/api/orders/{$orderId}/recommendations")
        ->assertOk()
        ->assertJsonCount(1, 'data.recommendations');
    expect($catBRecs->json('data.recommendations.0.freelancer_profile_id'))->toBe($fCatB->id);

    // Starting negotiation marks recommendation as chosen and locks skip & refresh
    $catBRecId = $catBRecs->json('data.recommendations.0.id');
    $this->postJson("/api/orders/{$orderId}/negotiations", [
        'freelancer_profile_id' => $fCatB->id,
        'body' => 'Halo kak, bisa tutor besok?',
    ])->assertCreated();

    expect(OrderRecommendation::query()->find($catBRecId)?->status)
        ->toBe(OrderRecommendation::STATUS_CHOSEN);

    $this->patchJson("/api/orders/{$orderId}/recommendations/{$catBRecId}/skip")->assertUnprocessable();
    $this->postJson("/api/orders/{$orderId}/recommendations/refresh")->assertUnprocessable();
});

it('builds accurate monthly job distribution report for admin including zero-job freelancers', function () {
    Setting::query()->create(['key' => 'tier_1_max', 'value' => '2']);
    Setting::query()->create(['key' => 'tier_2_max', 'value' => '5']);

    $admin = User::factory()->create(['nim' => 'L200240079', 'role' => 'admin']);
    $customer = User::factory()->create(['nim' => 'L200240100']);
    $cat = Category::query()->create(['name' => 'Antar Barang', 'min_price' => 5000, 'is_active' => true]);

    $busy = makeFreelancerWithSkill('L200240401', 'Sibuk', $cat);
    $idle = makeFreelancerWithSkill('L200240402', 'Belum Dapat Job', $cat);
    makeFreelancerWithSkill('L200240403', 'Pending Tidak Dihitung', $cat, [
        'status' => FreelancerProfile::STATUS_PENDING,
    ]);

    // 3 completed jobs in 2026-12 + 1 active job in 2026-12 + 2 completed jobs in 2026-11 (should not be counted in 2026-12)
    seedCompletedJobs($busy, $cat, $customer, 3, Carbon::create(2026, 12, 10, 10, 0, 0, 'UTC'));
    seedCompletedJobs($busy, $cat, $customer, 2, Carbon::create(2026, 11, 15, 10, 0, 0, 'UTC'));

    Order::query()->create([
        'customer_id' => $customer->id,
        'category_id' => $cat->id,
        'freelancer_profile_id' => $busy->id,
        'description' => 'Order aktif Desember',
        'pickup_name' => 'A',
        'pickup_lat' => -7.556,
        'pickup_lng' => 110.771,
        'dropoff_name' => 'B',
        'dropoff_lat' => -7.557,
        'dropoff_lng' => 110.772,
        'distance_km' => 0.2,
        'agreed_price' => 10000,
        'platform_fee' => 2000,
        'status' => Order::STATUS_IN_PROGRESS,
        'started_at' => Carbon::create(2026, 12, 20, 8, 0, 0, 'UTC'),
    ]);

    // Non-admin blocked
    Sanctum::actingAs($customer);
    $this->getJson('/api/admin/reports/job-distribution?month=2026-12')->assertForbidden();

    Sanctum::actingAs($admin);
    // Invalid month rejected
    $this->getJson('/api/admin/reports/job-distribution?month=2026-99')->assertUnprocessable();

    $report = $this->getJson('/api/admin/reports/job-distribution?month=2026-12')
        ->assertOk()
        ->assertJsonPath('data.month', '2026-12')
        ->assertJsonPath('data.summary.total_freelancers', 2)
        ->assertJsonPath('data.summary.total_jobs', 4)
        ->assertJsonPath('data.summary.freelancers_with_jobs', 1)
        ->assertJsonPath('data.summary.freelancers_without_jobs', 1)
        ->assertJsonCount(2, 'data.distribution')
        ->assertJsonCount(1, 'data.unassigned_freelancers');

    $dist = collect($report->json('data.distribution'));
    $busyRow = $dist->firstWhere('freelancer_profile_id', $busy->id);
    $idleRow = $dist->firstWhere('freelancer_profile_id', $idle->id);

    expect($busyRow['jobs_count'])->toBe(4)
        ->and($busyRow['completed_count'])->toBe(3)
        ->and($busyRow['active_count'])->toBe(1)
        ->and($busyRow['priority_tier'])->toBe(2);

    expect($idleRow['jobs_count'])->toBe(0)
        ->and($idleRow['priority_tier'])->toBe(0);

    expect($report->json('data.unassigned_freelancers.0.freelancer_profile_id'))->toBe($idle->id);
});

it('handles review edge cases: Carbon month overflow on day 31, null start_price, skip status guard, admin read-only flag, and refresh unlock after failed negotiation', function () {
    $admin = User::factory()->create(['nim' => 'L200240099', 'role' => 'admin']);
    $customer = User::factory()->create(['nim' => 'L200240150']);
    $cat = Category::query()->create(['name' => 'Jasa Nego', 'min_price' => 5000, 'is_active' => true]);

    // Freelancer with null start_price ("Sesuai nego")
    $fNullPrice = makeFreelancerWithSkill('L200240501', 'Nego Fleksibel', null);
    FreelancerCategory::query()->create([
        'freelancer_profile_id' => $fNullPrice->id,
        'category_id' => $cat->id,
        'start_price' => null,
        'experience' => 'Harga fleksibel',
    ]);
    $fOther = makeFreelancerWithSkill('L200240502', 'Alternatif', $cat, [], 8000);

    // 1. Public profile preserves null start_price (not coerced to 0)
    $pub = $this->getJson("/api/freelancers/{$fNullPrice->id}")->assertOk();
    expect($pub->json('data.skills.0.start_price'))->toBeNull();

    // 2. Recommendations preserve null start_price, expose can_interact=false to admin, unlock refresh after negotiation closes, and guard skip on non-open orders
    Sanctum::actingAs($customer);
    $orderId = $this->postJson('/api/orders', [
        'category_id' => $cat->id,
        'description' => 'Uji edge case rekomendasi.',
        'pickup_name' => 'A',
        'pickup_lat' => -7.556,
        'pickup_lng' => 110.771,
        'dropoff_name' => 'B',
        'dropoff_lat' => -7.557,
        'dropoff_lng' => 110.772,
    ])->assertCreated()->json('data.id');

    $recRes = $this->getJson("/api/orders/{$orderId}/recommendations")->assertOk();
    $nullRec = collect($recRes->json('data.recommendations'))->firstWhere('freelancer_profile_id', $fNullPrice->id);
    expect($recRes->json('data.can_interact'))->toBeTrue()
        ->and($nullRec['skill']['start_price'])->toBeNull();

    // Admin read-only view gets can_interact=false
    Sanctum::actingAs($admin);
    $this->getJson("/api/orders/{$orderId}/recommendations")
        ->assertOk()
        ->assertJsonPath('data.can_interact', false);

    // Customer starts negotiation -> refresh locked; closes negotiation -> refresh unlocked
    Sanctum::actingAs($customer);
    $negoId = $this->postJson("/api/orders/{$orderId}/negotiations", [
        'freelancer_profile_id' => $fNullPrice->id,
        'body' => 'Coba nego dulu',
    ])->assertCreated()->json('data.id');

    $this->postJson("/api/orders/{$orderId}/recommendations/refresh")->assertUnprocessable();

    $this->postJson("/api/negotiations/{$negoId}/close")->assertOk();

    $refreshed = $this->postJson("/api/orders/{$orderId}/recommendations/refresh")
        ->assertOk()
        ->assertJsonPath('data.can_refresh', true);
    expect(collect($refreshed->json('data.recommendations'))->pluck('freelancer_profile_id')->all())
        ->toContain($fOther->id)
        ->not->toContain($fNullPrice->id);

    // Skip blocked (422) once order is no longer open/negotiating
    $targetRecId = $refreshed->json('data.recommendations.0.id');
    Order::query()->whereKey($orderId)->update(['status' => Order::STATUS_IN_PROGRESS]);
    $this->patchJson("/api/orders/{$orderId}/recommendations/{$targetRecId}/skip")->assertUnprocessable();

    // 3. Carbon '!Y-m' does not overflow February when today is day 31 (2026-12-31)
    try {
        Carbon::setTestNow(Carbon::create(2026, 12, 31, 12, 0, 0, 'UTC'));
        seedCompletedJobs($fOther, $cat, $customer, 1, Carbon::create(2026, 2, 15, 10, 0, 0, 'UTC'));

        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/reports/job-distribution?month=2026-02')
            ->assertOk()
            ->assertJsonPath('data.month', '2026-02')
            ->assertJsonPath('data.summary.total_jobs', 1);

        // Non-string array month parameter returns 422 instead of silently falling back
        $this->getJson('/api/admin/reports/job-distribution?month[]=2026-02')->assertUnprocessable();
    } finally {
        Carbon::setTestNow();
    }
});
