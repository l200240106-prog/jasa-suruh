# Modul Bagian Atnan Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mengimplementasikan seluruh 7 fitur bagian Atnan (Kategori Jasa CRUD, Keahlian Freelancer CRUD, Portofolio CRUD, Profil Publik Freelancer, Algoritma Rekomendasi, Halaman Rekomendasi, dan Laporan Sebaran Job) pada branch `Atnan` di atas `origin/main`.

**Architecture:** 3 migration baru (`freelancer_categories`, `portfolios`, `order_recommendations`) + 1 service `RecommendationService` + 6 controller REST API baru di `/backend`, dan `atnanApi.js` + 6 halaman Vue 3 bergaya Taskora di `/frontend` dengan hook minimal ke alur order/negosiasi existing.

**Tech Stack:** Laravel 13, PHP 8.4, MariaDB/MySQL (`utf8mb4_unicode_ci`), Laravel Sanctum, Pest, Vue 3, Vite 8, Vue Router, Node `node:test`.

**Spec:** `docs/superpowers/specs/2026-12-22-atnan-module-design.md`

## Global Constraints
- Hanya mengubah branch `Atnan`; tidak menyentuh branch lain dan tidak meng-commit file lokal untracked milik user.
- Tidak membuat migration duplikat untuk `categories`, `freelancer_profiles`, atau `settings`.
- Seluruh tes existing (`OrderWorkflowTest`, `HealthCheckTest`, `ordersApi.test.js`, `api.test.js`) wajib tetap hijau.
- Profil publik freelancer tidak boleh mengekspos `email`, `phone`, atau `password`.
- Semua halaman Vue wajib mengikuti gaya Taskora (`main.css`), kontras WCAG AA (`>= 4.5:1`), state loading/empty/error, dan aksesibilitas keyboard.

## Review Focus
1. **Hapus kategori yang sudah dipakai order:** `DELETE /api/admin/categories/{category}` wajib menolak `422` (tidak melempar 500 SQL constraint violation).
2. **Ownership keahlian & portofolio:** Freelancer A tidak boleh mengubah/menghapus skill atau portofolio milik Freelancer B (`403`), dan file gambar lama di disk `public` terhapus saat gambar diganti/dihapus.
3. **Privasi profil publik:** `GET /api/freelancers/{freelancerProfile}` hanya menampilkan profil `approved` (atau pemilik/admin -> `404` selain itu) tanpa `email`/`phone`.
4. **Rekomendasi saat kategori berubah / refresh / skip / chosen:** `OrderController@update` meregenerasi rekomendasi bila `category_id` berubah; `POST /refresh` menolak `422` bila sudah ada `chosen` dan mendahulukan kandidat belum di-`skipped`; `PATCH /skip` memvalidasi `recommendation.order_id === order.id` (`404` bila beda) dan menolak `422` bila `chosen`.
5. **Laporan sebaran job dengan bulan valid/invalid & freelancer 0 job:** `?month=invalid` ditolak `422`; seluruh freelancer `approved` termasuk yang `0` job muncul di `distribution` dan `unassigned_freelancers`; `priority_tier` memakai skala `0–3` dari `completed_count` bulan terpilih.

---

### Task 1: Schema, Models, Storage Link, & CRUD APIs (Kategori, Keahlian, Portofolio)

**Files:**
- Create: `backend/database/migrations/2026_12_22_000001_create_freelancer_categories_table.php`, `backend/database/migrations/2026_12_22_000002_create_portfolios_table.php`, `backend/database/migrations/2026_12_22_000003_create_order_recommendations_table.php`
- Create: `backend/app/Models/FreelancerCategory.php`, `backend/app/Models/Portfolio.php`, `backend/app/Models/OrderRecommendation.php`
- Modify: `backend/app/Models/Category.php`, `backend/app/Models/FreelancerProfile.php`, `backend/app/Models/Order.php`, `backend/routes/api.php`
- Create: `backend/app/Http/Controllers/Api/AdminCategoryController.php`, `backend/app/Http/Controllers/Api/FreelancerSkillController.php`, `backend/app/Http/Controllers/Api/FreelancerPortfolioController.php`
- Test: `backend/tests/Feature/AtnanCrudTest.php`

**Interfaces:**
- Produces: Tables `freelancer_categories`, `portfolios`, `order_recommendations`; Models & relationships; Endpoints `/api/admin/categories*`, `/api/freelancer/skills*`, `/api/freelancer/portfolios*`.

- [ ] **Step 1:** Buat 3 migration dan 3 model baru beserta tambahan relasi di `Category`, `FreelancerProfile`, dan `Order`; jalankan `php artisan storage:link`.
- [ ] **Step 2 (RED):** Tulis `backend/tests/Feature/AtnanCrudTest.php` menguji: CRUD & toggle & proteksi hapus kategori oleh admin + 403 non-admin; CRUD keahlian freelancer (validasi duplikat, kategori nonaktif, `start_price < min_price`, ownership 403); CRUD portofolio dengan `Storage::fake('public')` (upload gambar, update ganti gambar menghapus file lama, delete menghapus file, ownership 403). Jalankan `php artisan test tests/Feature/AtnanCrudTest.php` -> Expected: FAIL (404).
- [ ] **Step 3 (GREEN):** Implementasikan `AdminCategoryController`, `FreelancerSkillController`, `FreelancerPortfolioController` dan daftarkan rutenya di `backend/routes/api.php`.
- [ ] **Step 4:** Jalankan `php artisan test` -> Expected: seluruh tes PASS (0 failures).
- [ ] **Step 5:** Commit eksplisit file Task 1 di branch `Atnan`.

---

### Task 2: Public Profile, Recommendation Engine + Order Hooks, Job Distribution Report, & Demo Seeder

**Files:**
- Create: `backend/app/Services/RecommendationService.php`, `backend/app/Http/Controllers/Api/PublicFreelancerController.php`, `backend/app/Http/Controllers/Api/OrderRecommendationController.php`, `backend/app/Http/Controllers/Api/AdminJobDistributionController.php`
- Modify: `backend/app/Http/Controllers/Api/OrderController.php`, `backend/app/Http/Controllers/Api/NegotiationController.php`, `backend/routes/api.php`, `backend/database/seeders/JasaSuruhDemoSeeder.php`
- Test: `backend/tests/Feature/AtnanRecommendationAndReportTest.php`

**Interfaces:**
- Consumes: Task 1 models & tables (`freelancer_categories`, `portfolios`, `order_recommendations`).
- Produces:
  - `GET /api/freelancers/{freelancerProfile}`
  - `GET /api/orders/{order}/recommendations`, `POST /api/orders/{order}/recommendations/refresh`, `PATCH /api/orders/{order}/recommendations/{recommendation}/skip`
  - `GET /api/admin/reports/job-distribution?month=YYYY-MM`

- [ ] **Step 1 (RED):** Tulis `backend/tests/Feature/AtnanRecommendationAndReportTest.php` menguji: profil publik freelancer (`approved` 200 tanpa `email`/`phone`, `pending` 404 untuk tamu/customer lain); algoritma rekomendasi (filter kategori, `is_available`, `approved`, bukan customer sendiri, `< max_active_jobs`, urutan `priority_tier` 0..3 dari job selesai 30 hari, acak pada tier setara, maksimal 5 tersimpan + `other_freelancers`); auto-generate di `OrderController@store`, regenerasi saat ubah `category_id` di `OrderController@update`, tandai `chosen` di `NegotiationController@store`, `skip` & validasi `404`/`422`, `refresh` memprioritaskan belum di-`skipped` dan `422` bila ada `chosen`; laporan sebaran job bulanan (format invalid `422`, non-admin `403`, angka akurat & `unassigned_freelancers`). Jalankan -> Expected: FAIL.
- [ ] **Step 2 (GREEN):** Implementasikan `RecommendationService`, 3 controller baru, hook minimal di `OrderController` & `NegotiationController`, rute di `routes/api.php`, dan perbarui `JasaSuruhDemoSeeder`.
- [ ] **Step 3:** Jalankan `php artisan test` -> Expected: seluruh tes PASS (termasuk `OrderWorkflowTest`, `HealthCheckTest`, `AtnanCrudTest`, `AtnanRecommendationAndReportTest`).
- [ ] **Step 4:** Jalankan `php artisan migrate` dan `php artisan db:seed --class=JasaSuruhDemoSeeder` di MySQL lokal.
- [ ] **Step 5:** Commit eksplisit file Task 2 di branch `Atnan`.

---

### Task 3: Frontend API Client & 6 Halaman Vue 3 Bergaya Taskora

**Files:**
- Create: `frontend/src/lib/atnanApi.js`, `frontend/src/lib/atnanApi.test.js`
- Create: `frontend/src/views/AdminCategoriesView.vue`, `frontend/src/views/AdminJobDistributionView.vue`, `frontend/src/views/FreelancerSkillsView.vue`, `frontend/src/views/FreelancerPortfoliosView.vue`, `frontend/src/views/FreelancerPublicProfileView.vue`, `frontend/src/views/OrderRecommendationsView.vue`
- Modify: `frontend/src/router/index.js`, `frontend/src/components/AppNavbar.vue`, `frontend/src/components/AppIcon.vue`, `frontend/src/composables/useRole.js`, `frontend/src/views/OrderFormView.vue`, `frontend/src/views/HomeView.vue`, `frontend/src/views/OrderDetailView.vue`

**Interfaces:**
- Consumes: Semua API Task 1 & Task 2 + `apiRequest` & `startNegotiation` dari `ordersApi.js`.
- Produces: 6 halaman Vue terhubung penuh ke API dan menu Taskora, lulus `npm test` dan `npm run build`.

- [ ] **Step 1 (RED):** Tulis `frontend/src/lib/atnanApi.test.js` (CRUD kategori, keahlian, multipart portofolio dengan FormData tanpa Content-Type JSON manual + CSRF header, profil publik, rekomendasi + skip + refresh, laporan sebaran job). Jalankan `npm test` -> Expected: FAIL.
- [ ] **Step 2 (GREEN):** Implementasikan `frontend/src/lib/atnanApi.js` (memanfaatkan `ordersApi.js` dan dukungan multipart FormData + CSRF Sanctum). Jalankan `npm test` -> Expected: PASS.
- [ ] **Step 3:** Bangun 6 halaman Vue baru (`AdminCategoriesView`, `AdminJobDistributionView`, `FreelancerSkillsView`, `FreelancerPortfoliosView`, `FreelancerPublicProfileView`, `OrderRecommendationsView`) + perbarui `router/index.js`, `AppNavbar.vue`, `AppIcon.vue`, `useRole.js`, `OrderFormView.vue`, `HomeView.vue`, dan `OrderDetailView.vue`.
- [ ] **Step 4:** Jalankan `npm test` dan `npm run build` di `frontend/`. Expected: 0 failures, build exit 0.
- [ ] **Step 5:** Commit eksplisit file Task 3 di branch `Atnan`.

---

### Task 4: Whole-Branch Independent Review & Final Verification

- [ ] **Step 1:** Dispatch fresh `research` subagent (`Model: "pro"`) untuk review seluruh diff `d024557..HEAD` terhadap spec, Review Focus, privasi, keamanan, aksesibilitas, dan tidak merusak modul Rifki.
- [ ] **Step 2:** Tangani semua temuan Critical/Important dalam 1 fix pass TDD (RED -> GREEN) bila ada; catat deferred minors.
- [ ] **Step 3:** Jalankan verifikasi akhir segar: `php artisan test`, `php artisan migrate:status`, `npm test`, `npm run build`, dan cek `git status` / `git branch -vv`.
