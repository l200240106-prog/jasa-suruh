<?php

use App\Models\Category;
use App\Models\FreelancerCategory;
use App\Models\FreelancerProfile;
use App\Models\Order;
use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function tinyPngBytes(): string
{
    return (string) base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
    );
}

function makeAtnanUsers(): array
{
    $admin = User::factory()->create(['nim' => 'L200240079', 'role' => 'admin']);
    $customer = User::factory()->create(['nim' => 'L200240101', 'role' => 'user']);

    $freelancerUserA = User::factory()->create(['nim' => 'L200240201', 'role' => 'user']);
    $profileA = FreelancerProfile::query()->create([
        'user_id' => $freelancerUserA->id,
        'bio' => 'Freelancer A',
        'status' => FreelancerProfile::STATUS_APPROVED,
        'is_available' => true,
    ]);

    $freelancerUserB = User::factory()->create(['nim' => 'L200240202', 'role' => 'user']);
    $profileB = FreelancerProfile::query()->create([
        'user_id' => $freelancerUserB->id,
        'bio' => 'Freelancer B',
        'status' => FreelancerProfile::STATUS_APPROVED,
        'is_available' => true,
    ]);

    return compact('admin', 'customer', 'freelancerUserA', 'profileA', 'freelancerUserB', 'profileB');
}

it('blocks non-admin from admin category management endpoints', function () {
    $fx = makeAtnanUsers();
    Sanctum::actingAs($fx['customer']);

    $this->getJson('/api/admin/categories')->assertForbidden();
    $this->postJson('/api/admin/categories', ['name' => 'Antar', 'min_price' => 5000])->assertForbidden();
});

it('allows admin full CRUD on categories and blocks deleting used category', function () {
    $fx = makeAtnanUsers();
    Sanctum::actingAs($fx['admin']);

    $created = $this->postJson('/api/admin/categories', [
        'name' => 'Jasa Print Express',
        'min_price' => 4000,
    ])->assertCreated();

    $categoryId = $created->json('data.id');

    $this->postJson('/api/admin/categories', [
        'name' => 'Jasa Print Express',
        'min_price' => 5000,
    ])->assertUnprocessable();

    $this->putJson("/api/admin/categories/{$categoryId}", [
        'name' => 'Print & Jilid',
        'min_price' => 6000,
        'is_active' => true,
    ])->assertOk()->assertJsonPath('data.min_price', 6000);

    $this->patchJson("/api/admin/categories/{$categoryId}/toggle")
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    // Inactive category must not appear on public active category list
    $this->getJson('/api/categories')
        ->assertOk()
        ->assertJsonCount(0, 'data');

    // Admin list still includes inactive category
    $this->getJson('/api/admin/categories?status=inactive')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    // Category used by an order cannot be deleted
    Order::query()->create([
        'customer_id' => $fx['customer']->id,
        'category_id' => $categoryId,
        'description' => 'Print 20 lembar laporan praktikum',
        'pickup_name' => 'Percetakan Kampus',
        'pickup_lat' => -7.556,
        'pickup_lng' => 110.771,
        'dropoff_name' => 'Gedung FKI',
        'dropoff_lat' => -7.557,
        'dropoff_lng' => 110.772,
        'distance_km' => 0.2,
        'platform_fee' => 2000,
        'status' => Order::STATUS_OPEN,
    ]);

    $this->deleteJson("/api/admin/categories/{$categoryId}")
        ->assertUnprocessable();
    expect(Category::query()->find($categoryId))->not->toBeNull();

    // Unused category can be deleted cleanly
    $unused = Category::query()->create(['name' => 'Belum Dipakai', 'min_price' => 5000, 'is_active' => true]);
    $this->deleteJson("/api/admin/categories/{$unused->id}")->assertOk();
    expect(Category::query()->find($unused->id))->toBeNull();
});

it('allows freelancer CRUD on skills with validation and ownership enforcement', function () {
    $fx = makeAtnanUsers();
    $active = Category::query()->create(['name' => 'Titip Beli', 'min_price' => 5000, 'is_active' => true]);
    $inactive = Category::query()->create(['name' => 'Nonaktif', 'min_price' => 5000, 'is_active' => false]);

    // Regular customer without freelancer profile is forbidden
    Sanctum::actingAs($fx['customer']);
    $this->getJson('/api/freelancer/skills')->assertForbidden();

    Sanctum::actingAs($fx['freelancerUserA']);

    // Inactive category rejected
    $this->postJson('/api/freelancer/skills', [
        'category_id' => $inactive->id,
        'start_price' => 6000,
    ])->assertUnprocessable();

    // start_price below category min_price rejected
    $this->postJson('/api/freelancer/skills', [
        'category_id' => $active->id,
        'start_price' => 3000,
    ])->assertUnprocessable();

    $created = $this->postJson('/api/freelancer/skills', [
        'category_id' => $active->id,
        'start_price' => 7000,
        'experience' => 'Berpengalaman 1 tahun di area Pabelan',
    ])->assertCreated();

    $skillId = $created->json('data.id');

    // Duplicate category for same freelancer rejected
    $this->postJson('/api/freelancer/skills', [
        'category_id' => $active->id,
        'start_price' => 8000,
    ])->assertUnprocessable();

    $this->getJson('/api/freelancer/skills')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->putJson("/api/freelancer/skills/{$skillId}", [
        'start_price' => 9000,
        'experience' => 'Update pengalaman',
    ])->assertOk()->assertJsonPath('data.start_price', 9000);

    // Freelancer B cannot modify or delete Freelancer A's skill
    Sanctum::actingAs($fx['freelancerUserB']);
    $this->putJson("/api/freelancer/skills/{$skillId}", ['start_price' => 10000])->assertForbidden();
    $this->deleteJson("/api/freelancer/skills/{$skillId}")->assertForbidden();

    Sanctum::actingAs($fx['freelancerUserA']);
    $this->deleteJson("/api/freelancer/skills/{$skillId}")->assertOk();
    expect(FreelancerCategory::query()->find($skillId))->toBeNull();
});

it('allows freelancer CRUD on portfolios with image upload, replacement cleanup, and ownership checks', function () {
    Storage::fake('public');
    $fx = makeAtnanUsers();
    $cat = Category::query()->create(['name' => 'Desain', 'min_price' => 15000, 'is_active' => true]);

    Sanctum::actingAs($fx['freelancerUserA']);

    $firstFile = UploadedFile::fake()->createWithContent('poster1.png', tinyPngBytes());
    $created = $this->post('/api/freelancer/portfolios', [
        'category_id' => $cat->id,
        'title' => 'Poster Seminar FKI',
        'description' => 'Desain poster acara seminar mahasiswa Informatika.',
        'image' => $firstFile,
        'link_url' => 'https://example.com/poster-fki',
    ], ['Accept' => 'application/json'])->assertCreated();

    $portfolioId = $created->json('data.id');
    $firstPath = $created->json('data.image_path');

    expect($firstPath)->not->toBeEmpty();
    Storage::disk('public')->assertExists($firstPath);
    expect($created->json('data.image_url'))->toContain($firstPath);

    // Replace image and verify old image is deleted
    $secondFile = UploadedFile::fake()->createWithContent('poster2.png', tinyPngBytes());
    $updated = $this->post("/api/freelancer/portfolios/{$portfolioId}", [
        '_method' => 'PUT',
        'title' => 'Poster Seminar FKI Rev 2',
        'description' => 'Revisi warna dan tipografi.',
        'image' => $secondFile,
        'link_url' => 'https://example.com/poster-v2',
    ], ['Accept' => 'application/json'])->assertOk();

    $secondPath = $updated->json('data.image_path');
    expect($secondPath)->not->toBe($firstPath);
    Storage::disk('public')->assertMissing($firstPath);
    Storage::disk('public')->assertExists($secondPath);

    // Clearing optional category_id and link_url on update sets them to null
    $cleared = $this->post("/api/freelancer/portfolios/{$portfolioId}", [
        '_method' => 'PUT',
        'category_id' => '',
        'title' => 'Poster Seminar FKI Rev 3',
        'description' => 'Hapus kategori dan tautan opsional.',
        'link_url' => '',
    ], ['Accept' => 'application/json'])->assertOk();
    expect($cleared->json('data.category_id'))->toBeNull()
        ->and($cleared->json('data.link_url'))->toBeNull();

    // Freelancer B cannot edit or delete Freelancer A's portfolio
    Sanctum::actingAs($fx['freelancerUserB']);
    $this->post("/api/freelancer/portfolios/{$portfolioId}", [
        '_method' => 'PUT',
        'title' => 'Bajakan',
        'description' => 'Coba ubah milik orang lain.',
    ], ['Accept' => 'application/json'])->assertForbidden();
    $this->deleteJson("/api/freelancer/portfolios/{$portfolioId}")->assertForbidden();

    // Owner deletes portfolio and image file is removed
    Sanctum::actingAs($fx['freelancerUserA']);
    $this->deleteJson("/api/freelancer/portfolios/{$portfolioId}")->assertOk();
    expect(Portfolio::query()->find($portfolioId))->toBeNull();
    Storage::disk('public')->assertMissing($secondPath);
});
