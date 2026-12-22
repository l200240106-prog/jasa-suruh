<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\FreelancerProfile;
use App\Models\Message;
use App\Models\Negotiation;
use App\Models\Order;
use App\Models\Place;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use App\Services\OrderWorkflowService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class JasaSuruhDemoSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'platform_fee' => '2000',
            'max_active_jobs' => '3',
            'tier_1_max' => '2',
            'tier_2_max' => '5',
            'nego_timeout_minutes' => '60',
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $categories = [
            ['name' => 'Titip Beli', 'min_price' => 5000],
            ['name' => 'Antar Barang', 'min_price' => 7000],
            ['name' => 'Fotokopi & Print', 'min_price' => 4000],
            ['name' => 'Jasa Antre', 'min_price' => 10000],
        ];

        $categoryMap = [];
        foreach ($categories as $categoryData) {
            $category = Category::query()->updateOrCreate(
                ['name' => $categoryData['name']],
                ['min_price' => $categoryData['min_price'], 'is_active' => true],
            );
            $categoryMap[$categoryData['name']] = $category;
        }

        User::query()->updateOrCreate(
            ['email' => 'admin@jasasuruh.test'],
            [
                'name' => 'Admin Jasa Suruh',
                'phone' => '081200000001',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ],
        );

        $budi = User::query()->updateOrCreate(
            ['email' => 'budi@student.ums.ac.id'],
            [
                'name' => 'Budi Santoso',
                'phone' => '081200000111',
                'password' => Hash::make('password'),
                'role' => 'user',
            ],
        );

        $siti = User::query()->updateOrCreate(
            ['email' => 'siti@student.ums.ac.id'],
            [
                'name' => 'Siti Aminah',
                'phone' => '081200000112',
                'password' => Hash::make('password'),
                'role' => 'user',
            ],
        );

        $andi = User::query()->updateOrCreate(
            ['email' => 'andi@student.ums.ac.id'],
            [
                'name' => 'Andi Pratama',
                'phone' => '081200000201',
                'password' => Hash::make('password'),
                'role' => 'user',
            ],
        );

        $rina = User::query()->updateOrCreate(
            ['email' => 'rina@student.ums.ac.id'],
            [
                'name' => 'Rina Kurnia',
                'phone' => '081200000202',
                'password' => Hash::make('password'),
                'role' => 'user',
            ],
        );

        $andiProfile = FreelancerProfile::query()->updateOrCreate(
            ['user_id' => $andi->id],
            [
                'bio' => 'Siap titip beli dan antar sekitar Kampus 2 UMS.',
                'status' => FreelancerProfile::STATUS_APPROVED,
                'is_available' => true,
                'lat' => -7.5567000,
                'lng' => 110.7712000,
                'position_name' => 'Gedung J Kampus 2',
                'completed_count' => 1,
            ],
        );

        FreelancerProfile::query()->updateOrCreate(
            ['user_id' => $rina->id],
            [
                'bio' => 'Cepat untuk print, fotokopi, dan antar dokumen.',
                'status' => FreelancerProfile::STATUS_APPROVED,
                'is_available' => true,
                'lat' => -7.5581000,
                'lng' => 110.7695000,
                'position_name' => 'Perpustakaan Pusat',
                'completed_count' => 0,
            ],
        );

        $dimas = User::query()->updateOrCreate(
            ['email' => 'dimas@student.ums.ac.id'],
            [
                'name' => 'Dimas Saputra',
                'phone' => '081200000203',
                'password' => Hash::make('password'),
                'role' => 'user',
            ],
        );

        FreelancerProfile::query()->updateOrCreate(
            ['user_id' => $dimas->id],
            [
                'bio' => 'Mahasiswa semester 5, siap bantu antar dokumen dan titip makanan di sekitar Kampus 1.',
                'status' => FreelancerProfile::STATUS_PENDING,
            ],
        );

        $publicPlaces = [
            ['name' => 'UMS Kampus 1', 'address' => 'Jl. A. Yani, Pabelan, Kartasura', 'lat' => -7.5575000, 'lng' => 110.7710000],
            ['name' => 'UMS Kampus 2', 'address' => 'Jl. A. Yani, Pabelan, Kartasura', 'lat' => -7.5567000, 'lng' => 110.7712000],
            ['name' => 'Perpustakaan Pusat UMS', 'address' => 'Kampus 2 UMS', 'lat' => -7.5581000, 'lng' => 110.7695000],
            ['name' => 'Stasiun Purwosari', 'address' => 'Jl. Slamet Riyadi, Laweyan, Surakarta', 'lat' => -7.5636000, 'lng' => 110.7966000],
        ];

        foreach ($publicPlaces as $place) {
            Place::query()->updateOrCreate(['user_id' => null, 'name' => $place['name']], $place);
        }

        Place::query()->updateOrCreate(
            ['user_id' => $budi->id, 'name' => 'Kos Putra Pabelan'],
            ['address' => 'Gang Mawar No. 7, Pabelan', 'lat' => -7.5594000, 'lng' => 110.7689000],
        );

        if (Order::query()->exists()) {
            return;
        }

        $workflow = app(OrderWorkflowService::class);
        $fee = $workflow->getPlatformFee();

        // Order 1: open
        Order::query()->create([
            'customer_id' => $budi->id,
            'category_id' => $categoryMap['Titip Beli']->id,
            'description' => 'Tolong belikan kopi susu gula aren 2 cup di Kedai Kopi Nilam.',
            'pickup_name' => 'Kedai Kopi Nilam',
            'pickup_lat' => -7.5561200,
            'pickup_lng' => 110.7720500,
            'dropoff_name' => 'Gedung FKI Lantai 2',
            'dropoff_lat' => -7.5569800,
            'dropoff_lng' => 110.7711000,
            'distance_km' => 0.1,
            'budget' => 12000,
            'platform_fee' => $fee,
            'status' => Order::STATUS_OPEN,
        ]);

        // Order 2: negotiating
        $negoOrder = Order::query()->create([
            'customer_id' => $siti->id,
            'category_id' => $categoryMap['Fotokopi & Print']->id,
            'description' => 'Print laporan praktikum 35 halaman jilid mika warna biru.',
            'pickup_name' => 'Percetakan Bintang Kampus',
            'pickup_lat' => -7.5554000,
            'pickup_lng' => 110.7703000,
            'dropoff_name' => 'Gedung Induk Siti Walidah',
            'dropoff_lat' => -7.5568000,
            'dropoff_lng' => 110.7709000,
            'distance_km' => 0.2,
            'budget' => 10000,
            'platform_fee' => $fee,
            'status' => Order::STATUS_NEGOTIATING,
        ]);

        $nego = Negotiation::query()->create([
            'order_id' => $negoOrder->id,
            'freelancer_profile_id' => $andiProfile->id,
            'status' => Negotiation::STATUS_OPEN,
            'last_offer' => 9000,
            'last_offer_by' => $andi->id,
        ]);

        Message::query()->create([
            'negotiation_id' => $nego->id,
            'sender_id' => $siti->id,
            'type' => Message::TYPE_TEXT,
            'body' => 'Halo kak, apakah bisa dibantu print dan jilid siang ini?',
        ]);

        Message::query()->create([
            'negotiation_id' => $nego->id,
            'sender_id' => $andi->id,
            'type' => Message::TYPE_OFFER,
            'body' => 'Bisa kak, saya ajukan ongkos jasa Rp9.000.',
            'offer_amount' => 9000,
        ]);

        // Order 3: completed with review
        $completedOrder = Order::query()->create([
            'customer_id' => $budi->id,
            'category_id' => $categoryMap['Antar Barang']->id,
            'freelancer_profile_id' => $andiProfile->id,
            'description' => 'Antar flashdisk dan charger laptop ke kos dekat Masjid Fadhlurrahman.',
            'pickup_name' => 'Lab Komputer FKI',
            'pickup_lat' => -7.5570000,
            'pickup_lng' => 110.7714000,
            'dropoff_name' => 'Kos Putra Pabelan',
            'dropoff_lat' => -7.5594000,
            'dropoff_lng' => 110.7689000,
            'distance_km' => 0.4,
            'budget' => 15000,
            'agreed_price' => 12000,
            'platform_fee' => $fee,
            'status' => Order::STATUS_COMPLETED,
            'started_at' => now()->subHours(5),
            'completed_at' => now()->subHours(4),
        ]);

        Review::query()->create([
            'order_id' => $completedOrder->id,
            'freelancer_profile_id' => $andiProfile->id,
            'customer_id' => $budi->id,
            'rating' => 5,
            'comment' => 'Sangat cepat dan ramah, barang sampai aman!',
        ]);

        $workflow->recalculateFreelancerRating($andiProfile->id);
    }
}
