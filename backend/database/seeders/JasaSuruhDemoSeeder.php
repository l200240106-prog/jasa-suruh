<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\FreelancerCategory;
use App\Models\FreelancerProfile;
use App\Models\Message;
use App\Models\Negotiation;
use App\Models\Order;
use App\Models\Place;
use App\Models\Portfolio;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use App\Services\OrderWorkflowService;
use App\Services\RecommendationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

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

        $rinaProfile = FreelancerProfile::query()->updateOrCreate(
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

        // Calon freelancer pending untuk demo verifikasi admin (Tasya)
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

        // Tempat umum & titik tersimpan (Tasya)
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

        // Freelancer tambahan terverifikasi untuk demo rekomendasi & laporan sebaran job (Atnan)
        $extraFreelancers = [
            [
                'key' => 'bagas',
                'email' => 'bagas@student.ums.ac.id',
                'name' => 'Bagas Pratama',
                'phone' => '081200000208',
                'bio' => 'Siap bantu titip beli makanan dan antar barang sekitar Pabelan.',
                'position_name' => 'Gerbang Utama Kampus 2',
                'completed_count' => 4,
            ],
            [
                'key' => 'nabila',
                'email' => 'nabila@student.ums.ac.id',
                'name' => 'Nabila Azzahra',
                'phone' => '081200000204',
                'bio' => 'Teliti untuk jasa antre loket akademik dan print tugas.',
                'position_name' => 'Gedung Induk Siti Walidah',
                'completed_count' => 2,
            ],
            [
                'key' => 'fajar',
                'email' => 'fajar@student.ums.ac.id',
                'name' => 'Fajar Nugroho',
                'phone' => '081200000205',
                'bio' => 'Punya motor dan box, cepat untuk antar barang dan titip beli.',
                'position_name' => 'Parkiran Fakultas Teknik',
                'completed_count' => 6,
            ],
            [
                'key' => 'citra',
                'email' => 'citra@student.ums.ac.id',
                'name' => 'Citra Dewi',
                'phone' => '081200000206',
                'bio' => 'Baru bergabung, siap cepat membantu titip beli dan fotokopi.',
                'position_name' => 'Kantin Kampus 1',
                'completed_count' => 0,
            ],
            [
                'key' => 'reza',
                'email' => 'reza@student.ums.ac.id',
                'name' => 'Reza Mahendra',
                'phone' => '081200000207',
                'bio' => 'Siap siaga di area FKI untuk antar barang, print, dan titip beli.',
                'position_name' => 'Gedung FKI Lantai 1',
                'completed_count' => 0,
            ],
        ];

        $extraProfiles = [];
        foreach ($extraFreelancers as $entry) {
            $user = User::query()->updateOrCreate(
                ['email' => $entry['email']],
                [
                    'name' => $entry['name'],
                    'phone' => $entry['phone'],
                    'password' => Hash::make('password'),
                    'role' => 'user',
                ],
            );

            $extraProfiles[$entry['key']] = FreelancerProfile::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'bio' => $entry['bio'],
                    'status' => FreelancerProfile::STATUS_APPROVED,
                    'is_available' => true,
                    'lat' => -7.5570000,
                    'lng' => 110.7708000,
                    'position_name' => $entry['position_name'],
                    'completed_count' => $entry['completed_count'],
                ],
            );
        }

        // Keahlian freelancer lintas kategori (idempotent)
        $skillMatrix = [
            [$andiProfile, 'Titip Beli', 6000, 'Berpengalaman titip beli makanan dan keperluan harian sekitar UMS.'],
            [$andiProfile, 'Antar Barang', 8000, 'Pengantaran cepat area Kampus 1, Kampus 2, dan Pabelan.'],
            [$andiProfile, 'Fotokopi & Print', 5000, 'Paham percetakan sekitar kampus dengan hasil rapi.'],
            [$rinaProfile, 'Titip Beli', 5000, 'Cepat melayani titip beli sekitar perpustakaan dan kantin.'],
            [$rinaProfile, 'Fotokopi & Print', 4500, 'Cepat untuk print warna, hitam putih, dan jilid mika.'],
            [$rinaProfile, 'Jasa Antre', 10000, 'Sabar membantu antre loket layanan mahasiswa.'],
            [$extraProfiles['bagas'], 'Titip Beli', 6000, 'Hafal warung dan kedai kopi populer sekitar UMS.'],
            [$extraProfiles['bagas'], 'Antar Barang', 7500, 'Siap antar dokumen dan paket kos.'],
            [$extraProfiles['nabila'], 'Titip Beli', 5500, 'Teliti mencatat pesanan agar tidak tertukar.'],
            [$extraProfiles['nabila'], 'Jasa Antre', 11000, 'Berpengalaman antre administrasi kampus.'],
            [$extraProfiles['nabila'], 'Fotokopi & Print', 5000, 'Bantu cek margin dan format sebelum dicetak.'],
            [$extraProfiles['fajar'], 'Titip Beli', 7000, 'Bisa bawa pesanan banyak dengan boks motor.'],
            [$extraProfiles['fajar'], 'Antar Barang', 9000, 'Aman untuk barang agak besar seperti galon atau kardus.'],
            [$extraProfiles['citra'], 'Titip Beli', 5000, 'Responsif dan siap bantu kapan saja di sela kuliah.'],
            [$extraProfiles['citra'], 'Fotokopi & Print', 4500, 'Siap bantu fotokopi diktat dan modul praktikum.'],
            [$extraProfiles['reza'], 'Titip Beli', 5500, 'Aktif di sekitar Gedung FKI dan siap berangkat cepat.'],
            [$extraProfiles['reza'], 'Antar Barang', 7000, 'Pengantaran tepat waktu ke kos sekitar Pabelan.'],
            [$extraProfiles['reza'], 'Jasa Antre', 10000, 'Siap bantu antre KTM, legalisir, dan berkas fakultas.'],
        ];

        foreach ($skillMatrix as [$profile, $categoryName, $startPrice, $experience]) {
            FreelancerCategory::query()->updateOrCreate(
                [
                    'freelancer_profile_id' => $profile->id,
                    'category_id' => $categoryMap[$categoryName]->id,
                ],
                [
                    'start_price' => $startPrice,
                    'experience' => $experience,
                ],
            );
        }

        // Portofolio contoh dengan file PNG valid di public disk (idempotent)
        $demoPng = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAEAAAABACAIAAAAlC+aJAAAAPklEQVR42u3PMQEAAAwCoNm/9HI83ABh7aqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqo+B1A5AAHqA1qUAAAAAElFTkSuQmCC',
            true,
        );
        if ($demoPng !== false) {
            if (! Storage::disk('public')->exists('portfolios/demo-antar-dokumen.png')) {
                Storage::disk('public')->put('portfolios/demo-antar-dokumen.png', $demoPng);
            }
            if (! Storage::disk('public')->exists('portfolios/demo-print-laporan.png')) {
                Storage::disk('public')->put('portfolios/demo-print-laporan.png', $demoPng);
            }
        }

        Portfolio::query()->updateOrCreate(
            [
                'freelancer_profile_id' => $andiProfile->id,
                'title' => 'Pengantaran Cepat Berkas Praktikum FKI',
            ],
            [
                'category_id' => $categoryMap['Antar Barang']->id,
                'description' => 'Mengantar bundel laporan praktikum dan komponen elektronika dari Kampus 2 ke kos mahasiswa dalam 15 menit.',
                'image_path' => 'portfolios/demo-antar-dokumen.png',
                'link_url' => null,
            ],
        );

        Portfolio::query()->updateOrCreate(
            [
                'freelancer_profile_id' => $rinaProfile->id,
                'title' => 'Print & Jilid Rapi Skripsi 120 Halaman',
            ],
            [
                'category_id' => $categoryMap['Fotokopi & Print']->id,
                'description' => 'Cetak warna bab lampiran, pengecekan urutan halaman, dan jilid softcover siap bimbingan.',
                'image_path' => 'portfolios/demo-print-laporan.png',
                'link_url' => null,
            ],
        );

        $workflow = app(OrderWorkflowService::class);
        $recommendations = app(RecommendationService::class);
        $fee = $workflow->getPlatformFee();

        if (Order::query()->where('description', 'like', '[Demo Sebaran]%')->doesntExist()) {
            $loadPlan = [
                [$extraProfiles['bagas'], 'Titip Beli', 4],
                [$extraProfiles['nabila'], 'Jasa Antre', 2],
                [$extraProfiles['fajar'], 'Antar Barang', 6],
            ];

            foreach ($loadPlan as [$profile, $categoryName, $count]) {
                for ($i = 1; $i <= $count; $i++) {
                    $completedAt = now()->subHours($i * 2);
                    if ($completedAt->lt(now()->startOfMonth())) {
                        $completedAt = now()->startOfMonth()->addMinutes($i * 15);
                    }
                    Order::query()->create([
                        'customer_id' => $siti->id,
                        'category_id' => $categoryMap[$categoryName]->id,
                        'freelancer_profile_id' => $profile->id,
                        'description' => "[Demo Sebaran] {$categoryName} #{$i}",
                        'pickup_name' => 'Area Kampus 2 UMS',
                        'pickup_lat' => -7.5567000,
                        'pickup_lng' => 110.7712000,
                        'dropoff_name' => 'Kos Mahasiswa Pabelan',
                        'dropoff_lat' => -7.5585000,
                        'dropoff_lng' => 110.7695000,
                        'distance_km' => 0.3,
                        'budget' => 10000,
                        'agreed_price' => 9000,
                        'platform_fee' => $fee,
                        'status' => Order::STATUS_COMPLETED,
                        'started_at' => $completedAt->copy()->subMinutes(40),
                        'completed_at' => $completedAt,
                    ]);
                }
            }
        }

        if (Order::query()->where('description', 'not like', '[Demo Sebaran]%')->exists()) {
            Order::query()
                ->where('status', Order::STATUS_OPEN)
                ->get()
                ->each(fn (Order $openOrder) => $recommendations->ensureGeneratedForOrder($openOrder));

            return;
        }

        // Order 1: open
        $openOrder = Order::query()->create([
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
        $recommendations->ensureGeneratedForOrder($openOrder);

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
