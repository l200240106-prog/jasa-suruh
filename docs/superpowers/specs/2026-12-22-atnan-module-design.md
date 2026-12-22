# Desain Modul Bagian Atnan (Kategori, Keahlian, Portofolio, Rekomendasi, & Laporan Sebaran Job)

## Intent & Tujuan
Melengkapi aplikasi web **Taskora / Jasa Suruh** dengan seluruh ruang lingkup modul **Atnan Septian Wijanarko (L200240079)** sesuai spesifikasi `README.md`, di atas fondasi Laravel 13 API + Vue 3 SPA (desain Taskora) yang sudah di-merge ke `origin/main` (`d024557`). Seluruh pengerjaan hanya dilakukan pada branch **`Atnan`**.

## Goals, Non-Goals, & Anti-Goals
- **Goals:**
  1. **Admin — Kategori Jasa (CRUD)** di `/admin/kategori` (tambah, ubah nama & `min_price`, aktif/nonaktif, hapus jika belum dipakai pesanan).
  2. **Freelancer — Keahlian Freelancer (CRUD)** di `/freelancer/keahlian` (pilih kategori aktif, isi `start_price` & `experience`, ubah, hapus).
  3. **Freelancer — Portofolio (CRUD)** di `/freelancer/portofolio` (judul, deskripsi, upload file gambar ke disk `public`, tautan opsional, kategori opsional, ubah, hapus).
  4. **Customer/Publik — Profil Publik Freelancer** di `/profil-freelancer/:id` (bio, foto, status siap, keahlian, rating, portofolio, dan ulasan).
  5. **Sistem — Algoritma Rekomendasi Pemerataan Beban Kerja** (`RecommendationService`) yang memfilter kandidat sesuai kategori & ketersediaan, menghitung beban 30 hari, mengelompokkan `priority_tier`, mengacak yang setara, dan menyimpan 5 teratas ke `order_recommendations`.
  6. **Customer — Halaman Rekomendasi Freelancer** di `/pesanan/:id/rekomendasi` (tampilkan 5 rekomendasi, lewati rekomendasi, lihat profil, mulai negosiasi, serta pilih freelancer lain di kategori sama).
  7. **Admin — Laporan Sebaran Job** di `/admin/sebaran-job` (jumlah job per freelancer per bulan + daftar freelancer yang belum mendapat pekerjaan).
- **Non-Goals:**
  - Tidak mengerjakan modul **Tasya** (autentikasi `/masuk`/`/daftar`, profil pengguna, pendaftaran/verifikasi freelancer, manajemen pengguna, titik tersimpan, tempat umum, pengaturan sistem).
  - Tidak mengubah perilaku inti modul **Rifki** (CRUD pesanan, chat negosiasi, update status pekerjaan, CRUD ulasan, pengawasan pesanan admin) selain hook minimal yang diperlukan integrasi rekomendasi dan tautan navigasi.
  - Tidak mengubah branch lain selain **`Atnan`** (tidak menyentuh `main`, `beta`, `alpha`, `rifki`, `TasyaLead`), dan tidak meng-commit file lokal untracked milik user di root/frontend.
- **Anti-Goals:**
  - Membuat migration duplikat untuk tabel `categories`, `freelancer_profiles`, atau `settings` yang sudah ada di `origin/main`.
  - Mematahkan `OrderWorkflowTest` atau `ordersApi.test.js` yang sudah lulus di `origin/main`.
  - Mengekspos data pribadi (`email`, `phone`, `password`) di endpoint profil publik freelancer.
  - Menampilkan data/angka statistik palsu di laporan atau rekomendasi.

## Constraints
- **Branch kerja:** `Atnan` (berbasis `origin/main` `d024557`, tracking `origin/Atnan`).
- **Stack aktual (mengikuti `origin/main`):** Laravel 13 (PHP 8.4), MySQL/MariaDB 10.4.32 (`utf8mb4_unicode_ci`), Laravel Sanctum, Pest, Vue 3 + Vite 8 + Vue Router (JavaScript murni), Node `node:test`.
- **Desain UI:** Mengikuti sistem desain **Taskora** yang sudah ada di `frontend/src/assets/main.css` (palet cokelat/krem/karamel, kelas `.page-container`, `.card-panel`, `.btn`, `.form-grid`, `.alert`, dll.), dengan penyesuaian kontras WCAG AA (`>= 4.5:1`) pada badge/teks baru agar tetap terbaca baik, serta semua state UI (loading, empty, error) dan aksesibilitas keyboard (`Tab`, `Enter`, `Escape`, focus ring jelas).
- **Storage file portofolio:** Menggunakan disk `public` (`storage/app/public/portfolios`) dengan `php artisan storage:link` dan pembersihan file lama saat gambar diganti atau portofolio dihapus.

## Approaches Considered
1. **Pendekatan A — Terintegrasi penuh ke alur pesanan di branch `Atnan` (Dipilih):**
   - Bekerja di branch `Atnan` (dari `origin/main`).
   - Menambahkan 3 migration baru (`freelancer_categories`, `portfolios`, `order_recommendations`), 1 service khusus (`RecommendationService`), 6 controller API baru, dan 6 halaman Vue baru.
   - Hook ringan ke modul Rifki: memanggil `RecommendationService::generateForOrder($order)` di `OrderController@store`, memanggil `RecommendationService::markChosen(...)` di `NegotiationController@store`, mengarahkan `OrderFormView` ke `/pesanan/:id/rekomendasi` setelah buat pesanan baru, serta menambahkan tautan navigasi di `AppNavbar.vue` dan `OrderDetailView.vue`.
   - *Trade-off:* Menyentuh 5 file Rifki dengan perubahan sangat kecil (1–15 baris), tetapi menghadirkan alur end-to-end sesuai `README.md` dan seluruh tes Rifki tetap terjaga hijau.
2. **Pendekatan B — Terpisah tanpa menyentuh `OrderController` / `OrderFormView`:**
   - Rekomendasi hanya digenerate saat customer membuka halaman rekomendasi secara manual dari detail pesanan.
   - *Trade-off:* Sedikit lebih kecil peluang konflik merge, tetapi memutus alur otomatis *Buat pesanan -> Rekomendasi freelancer* yang ditetapkan di `README.md`.

## Keputusan User
- Hanya mengerjakan bagian **Atnan** (7 fitur, 4 tabel ERD).
- Hanya mengubah branch **`Atnan`** (berbasis `origin/main`).

---

## Arsitektur & Spesifikasi Detail

### 1. Skema Database (3 Migration Baru + 1 Tabel Existing)
Tabel `categories` sudah ada (`id`, `name` unique, `min_price` unsignedInteger, `is_active` boolean). Tambahkan 3 migration dengan timestamp setelah `2026_12_01_000104`:

1. **`freelancer_categories`:**
   - `id` (PK)
   - `freelancer_profile_id` (`foreignId -> freelancer_profiles`, `cascadeOnDelete`)
   - `category_id` (`foreignId -> categories`, `cascadeOnDelete`)
   - `start_price` (`unsignedInteger`, nullable)
   - `experience` (`string(255)`, nullable)
   - `unique(['freelancer_profile_id', 'category_id'])`
   - `timestamps`
2. **`portfolios`:**
   - `id` (PK)
   - `freelancer_profile_id` (`foreignId -> freelancer_profiles`, `cascadeOnDelete`)
   - `category_id` (`foreignId -> categories`, nullable, `nullOnDelete`)
   - `title` (`string(150)`)
   - `description` (`text`)
   - `image_path` (`string(255)`)
   - `link_url` (`string(500)`, nullable)
   - `timestamps`
3. **`order_recommendations`:**
   - `id` (PK)
   - `order_id` (`foreignId -> orders`, `cascadeOnDelete`)
   - `freelancer_profile_id` (`foreignId -> freelancer_profiles`, `cascadeOnDelete`)
   - `priority_tier` (`unsignedTinyInteger`: `0` = paling atas, `1`, `2`, `3`)
   - `rank` (`unsignedTinyInteger`: `1`–`5`)
   - `load_count` (`unsignedInteger`: jumlah job selesai 30 hari terakhir)
   - `status` (`string(20)`, default `'shown'`; nilai: `'shown'`, `'chosen'`, `'skipped'`)
   - `unique(['order_id', 'freelancer_profile_id'])`
   - `timestamps`

### 2. Model & Relasi
- Model baru: `FreelancerCategory`, `Portfolio` (dengan accessor `image_url` dari `Storage::disk('public')->url($this->image_path)`), `OrderRecommendation` (konstanta `STATUS_SHOWN`, `STATUS_CHOSEN`, `STATUS_SKIPPED`).
- Tambahan relasi pada model existing:
  - `Category`: `freelancerCategories()`, `portfolios()`.
  - `FreelancerProfile`: `skills()` (`hasMany(FreelancerCategory::class)`), `categories()` (`belongsToMany(Category::class, 'freelancer_categories')`), `portfolios()`, `recommendations()`.
  - `Order`: `recommendations()`.

### 3. Algoritma Rekomendasi (`App\Services\RecommendationService`)
- **Konstanta & Settings:** Membaca dari `Setting::getInt(...)`:
  - `max_active_jobs` (default `3`, minimal `1`)
  - `tier_1_max` (default `2`)
  - `tier_2_max` (default `5`)
- **Kriteria kandidat eligible untuk `$order`:**
  1. `freelancer_profiles.status === 'approved'`
  2. `freelancer_profiles.is_available === true`
  3. `freelancer_profiles.user_id !== $order->customer_id`
  4. Terdaftar pada `freelancer_categories` untuk `$order->category_id`
  5. Jumlah pekerjaan aktif (`orders` dengan status `in_progress` atau `delivering`) `< max_active_jobs`
  6. Tidak memiliki negosiasi berstatus `failed` pada `$order->id`.
- **Perhitungan beban & prioritas:**
  - `load_count`: jumlah order dengan `freelancer_profile_id = profile.id`, `status = 'completed'`, dan `completed_at >= now()->subDays(30)`.
  - `priority_tier`:
    - `0` jika `load_count === 0` (belum mendapat pekerjaan 30 hari terakhir — prioritas paling atas)
    - `1` jika `1 <= load_count <= tier_1_max`
    - `2` jika `tier_1_max < load_count <= tier_2_max`
    - `3` jika `load_count > tier_2_max`
- **Pengacakan adil & penyimpanan (`generateForOrder` / `regenerateForOrder`):**
  - Kelompokkan kandidat per `priority_tier` (`0 -> 1 -> 2 -> 3`). Di dalam setiap tier yang sama, acak urutan kandidat (`->shuffle()`, dengan opsi callable shuffler internal untuk uji deterministik, sambil tetap menguji bahwa pengacakan berjalan pada tier setara).
  - Ambil maksimal **5** kandidat teratas, simpan di `order_recommendations` dalam `DB::transaction` dengan `rank` `1..N` dan `status = 'shown'`.
  - Dipanggil otomatis saat `OrderController@store` membuat pesanan baru (non-breaking: jika 0 kandidat cocok, simpan 0 baris tanpa error), saat `OrderController@update` mengubah `category_id` pada pesanan `open` (menghapus rekomendasi kategori lama dan men-generate ulang untuk kategori baru — *pilihan builder*), serta lazy-generate saat `GET /api/orders/{order}/recommendations` jika pesanan masih `open`/`negotiating` dan belum punya rekomendasi.
  - **Aturan `POST /api/orders/{order}/recommendations/refresh` (*pilihan builder*):** Hanya diizinkan selama `order.status` adalah `open` atau `negotiating` dan **belum ada** rekomendasi berstatus `chosen` (jika sudah ada `chosen` atau order bukan `open`/`negotiating`, kembalikan `422` dan tombol "Acak Ulang" dinonaktifkan di UI). Saat refresh, baris lama (`shown`/`skipped`) dihapus lalu diisi ulang dengan 5 kandidat baru, mendahulukan kandidat yang sebelumnya belum `skipped` bila jumlah kandidat eligible > 5.
- **Tandai `chosen` (`markChosen`):** Saat negosiasi dibuka di `NegotiationController@store`, ubah `order_recommendations.status` menjadi `'chosen'` untuk `(order_id, freelancer_profile_id)` jika baris tersebut ada.
- **Freelancer lain (`otherEligibleFreelancers`):** Freelancer `approved` + `is_available = true` + punya keahlian `$order->category_id` + `user_id !== $order->customer_id` + belum masuk daftar `order_recommendations` pada `$order->id`, diurutkan dari yang belum penuh (`is_full asc`), `load_count asc`, `rating_avg desc`.
- **Kompatibilitas modul Rifki:** `OrderWorkflowService::recommendedFreelancers()` dan `GET /api/freelancers` dibiarkan tetap utuh agar seluruh `OrderWorkflowTest` tetap lulus tanpa perubahan perilaku.

### 4. Kontrak REST API (`backend/routes/api.php`)
- **Publik (tanpa login wajib):**
  - `GET /api/freelancers/{freelancerProfile}` -> `PublicFreelancerController@show`. Mengembalikan profil publik freelancer (`approved`; kembalikan `404` jika belum `approved` kecuali diakses pemilik sendiri/admin): `id`, `bio`, `photo`, `status`, `is_available`, `position_name`, `rating_avg`, `rating_count`, `completed_count`, `active_jobs_count`, `is_full`, `user` (`id`, `name`, `prodi` — tanpa `email`/`phone`), `skills` (dengan `category`, `start_price`, `experience`), `portfolios` (dengan `image_url`, `category`, `link_url`), dan `reviews` terbaru (maks. 20 dengan nama customer, rating, komentar, `created_at`).
- **Authenticated (`auth:sanctum`):**
  - **Admin Kategori (`$user->isAdmin()` -> 403 jika bukan):**
    - `GET /api/admin/categories` (filter query `search`, `status`: `all`/`active`/`inactive`; sertakan `orders_count`, `skills_count`).
    - `POST /api/admin/categories` (`name` required unique max:100, `min_price` required int min:0, `is_active` boolean optional) -> `201`.
    - `PUT /api/admin/categories/{category}` (`name` required unique ignore self max:100, `min_price` required int min:0, `is_active` boolean optional) -> `200`.
    - `PATCH /api/admin/categories/{category}/toggle` -> balik `is_active` -> `200`.
    - `DELETE /api/admin/categories/{category}` -> `422` bila sudah dipakai di `orders`; hapus bila belum dipakai -> `200`.
  - **Admin Laporan Sebaran Job (`$user->isAdmin()` -> 403 jika bukan):**
    - `GET /api/admin/reports/job-distribution?month=YYYY-MM` (default bulan ini sesuai `config('app.timezone')` agar konsisten dengan `OrderWorkflowService::recommendedFreelancers()` tanpa mengubah timezone global — *pilihan builder*; validasi `Y-m` -> `422` bila format salah).
    - Mengembalikan `month`, `summary` (`total_freelancers`, `total_jobs`, `freelancers_with_jobs`, `freelancers_without_jobs`, `average_jobs_per_freelancer`), `distribution` (seluruh freelancer `approved` urut `jobs_count desc`, `rating_avg desc`, berisi `jobs_count`, `completed_count`, `active_count`, `priority_tier`, `skills`, `is_available`), dan `unassigned_freelancers` (freelancer `approved` dengan `jobs_count === 0` pada bulan tersebut).
    - Definisi `jobs_count` bulanan: jumlah order milik `freelancer_profile_id` dengan status `in_progress`, `delivering`, atau `completed` yang `COALESCE(completed_at, started_at, created_at)` berada dalam rentang bulan `YYYY-MM`.
    - Definisi `priority_tier` pada laporan (*pilihan builder*): dihitung dari `completed_count` bulan terpilih menggunakan `tier_1_max` & `tier_2_max` dengan skala `0–3` (`0` bila `0` job selesai, `1` bila `<= tier_1_max`, `2` bila `<= tier_2_max`, `3` bila `> tier_2_max`), konsisten dengan ERD (`0 = paling atas`) dan mendukung peninjauan bulan historis.
  - **Freelancer Keahlian (`$user->freelancerProfile` wajib ada -> 403 jika belum):**
    - `GET /api/freelancer/skills`
    - `POST /api/freelancer/skills` (`category_id` required aktif & unik per freelancer, `start_price` nullable int >= `category.min_price`, `experience` nullable string max:255) -> `201`.
    - `PUT /api/freelancer/skills/{skill}` (ownership check -> `403`, validasi `start_price` >= `category.min_price`, `experience` max:255) -> `200`.
    - `DELETE /api/freelancer/skills/{skill}` (ownership check -> `403`) -> `200`.
  - **Freelancer Portofolio (`$user->freelancerProfile` wajib ada -> 403 jika belum):**
    - `GET /api/freelancer/portfolios`
    - `POST /api/freelancer/portfolios` (`multipart/form-data`: `title` required max:150, `description` required max:2000, `image` required image `jpg,jpeg,png,webp` max:2048 KB, `category_id` nullable exists:categories,id, `link_url` nullable url max:500) -> `201`.
    - `POST /api/freelancer/portfolios/{portfolio}` (atau `PUT` / `_method=PUT`; ownership check -> `403`; `image` optional; hapus file gambar lama di disk `public` jika diganti) -> `200`.
    - `DELETE /api/freelancer/portfolios/{portfolio}` (ownership check -> `403`; hapus file gambar di disk `public` jika ada) -> `200`.
  - **Rekomendasi Pesanan (pemilik pesanan atau admin -> 403 selain itu):**
    - `GET /api/orders/{order}/recommendations` (auto-generate bila order `open`/`negotiating` dan belum ada baris rekomendasi; kembalikan `order`, `recommendations` urut `rank` 1..5 lengkap dengan skill `start_price`/`experience`, serta `other_freelancers`).
    - `POST /api/orders/{order}/recommendations/refresh` (khusus pemilik pesanan, status `open`/`negotiating`, dan belum ada rekomendasi `chosen` — kembalikan `422` selain itu; regenerasi 5 rekomendasi teratas dengan mendahulukan kandidat yang belum pernah di-`skipped`).
    - `PATCH /api/orders/{order}/recommendations/{recommendation}/skip` (khusus pemilik pesanan; pastikan `recommendation.order_id === order.id` -> `404` jika tidak cocok; ubah `shown` -> `skipped`, tolak `422` jika sudah `chosen`).

### 5. Frontend Vue 3 (`/frontend`)
- **API Client baru:** `frontend/src/lib/atnanApi.js` (memanfaatkan `apiRequest` dari `ordersApi.js` untuk JSON + helper `apiMultipartRequest` dengan CSRF Sanctum & Bearer token untuk upload gambar portofolio), plus unit test `frontend/src/lib/atnanApi.test.js`.
- **6 Halaman Vue Baru (mengikuti gaya Taskora di `main.css`):**
  1. `AdminCategoriesView.vue` (`/admin/kategori`) — tabel + form tambah/ubah kategori, filter status/pencarian, tombol aktif/nonaktif, tombol hapus (nonaktif/terproteksi bila `orders_count > 0` dengan alasan jelas).
  2. `AdminJobDistributionView.vue` (`/admin/sebaran-job`) — pemilih bulan (`YYYY-MM`), 4 kartu ringkasan real, tabel + bar proporsional sebaran job per freelancer, dan bagian khusus daftar freelancer yang belum dapat job bulan ini.
  3. `FreelancerSkillsView.vue` (`/freelancer/keahlian`) — daftar keahlian + form tambah/ubah/hapus (menampilkan `min_price` kategori terpilih sebagai acuan minimal `start_price`).
  4. `FreelancerPortfoliosView.vue` (`/freelancer/portofolio`) — galeri kartu portofolio + form tambah/ubah/hapus dengan unggah file gambar + preview sebelum unggah + tautan eksternal opsional (`rel="noopener noreferrer"`).
  5. `FreelancerPublicProfileView.vue` (`/profil-freelancer/:id`) — profil lengkap freelancer (identitas, status siap, ringkasan rating & job selesai, daftar keahlian + harga mulai, galeri portofolio, daftar ulasan, tombol **Mulai Nego** jika dibuka dengan query `?order=<id>`).
  6. `OrderRecommendationsView.vue` (`/pesanan/:id/rekomendasi`) — ringkasan pesanan, 5 kartu rekomendasi utama (peringkat, label prioritas pemerataan, jumlah job 30 hari, rating, harga mulai, tombol **Lihat Profil**, **Mulai Nego**, **Lewati**), tombol **Acak Ulang Rekomendasi** (aktif hanya saat `open`/`negotiating` dan belum ada yang `chosen`), serta bagian **Pilihan Freelancer Lain** di kategori yang sama.
- **Navigasi & Integrasi Ringan:**
  - `frontend/src/router/index.js`: daftarkan ke-6 route baru.
  - `frontend/src/components/AppNavbar.vue`: tambahkan menu `Keahlian` & `Portofolio` pada mode `freelancer`, serta `Kategori Jasa` & `Sebaran Job` pada mode `admin`, dan perbarui `activeKey`.
  - `frontend/src/views/OrderFormView.vue` & `frontend/src/views/HomeView.vue` (*pilihan builder*): setelah membuat pesanan baru (baik lewat form lengkap maupun form cepat di beranda), arahkan ke `/pesanan/${createdId}/rekomendasi` agar alur *Buat pesanan -> Rekomendasi freelancer* konsisten.
  - `frontend/src/views/OrderDetailView.vue`: tambahkan tautan ke `/pesanan/${order.id}/rekomendasi` (saat `open`/`negotiating`) dan tautan nama freelancer ke `/profil-freelancer/${id}`.

### 6. Demo Data (`JasaSuruhDemoSeeder`)
- Tambahkan 4–5 freelancer demo `approved` tambahan (total >= 6 freelancer `approved` di kategori yang sama) dengan variasi jumlah job selesai 30 hari terakhir (termasuk minimal 2 freelancer dengan `0` job bulan ini), keahlian `freelancer_categories`, dan contoh `portfolios` agar fitur 5 rekomendasi + freelancer lain + laporan sebaran job bisa langsung diuji nyata.

## What's Left to the Builder
- Penamaan helper/validasi internal di masing-masing controller dan struktur komponen kecil di dalam 6 view Vue baru.
- Penyesuaian warna teks badge baru agar kontras WCAG AA (`>= 4.5:1`) terpenuhi tanpa merusak palet Taskora existing.
- Penyusunan test suite Pest menyeluruh untuk seluruh 7 fitur (CRUD, authorization 403, ownership, proteksi hapus kategori, upload & penghapusan file gambar memakai `Storage::fake('public')`, algoritma rekomendasi & tier/shuffle, serta laporan bulanan) dan unit test frontend `atnanApi.test.js`.
