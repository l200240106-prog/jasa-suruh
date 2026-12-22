# Setup Proyek Jasa Suruh (Laravel API + Vue SPA + MySQL) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyiapkan fondasi repositori `jasa-suruh` pada branch `beta` dengan backend Laravel REST API (`/backend`) terhubung ke MySQL/MariaDB dan frontend Vue 3 SPA (`/frontend`) yang terverifikasi saling terhubung.

**Architecture:** Dua proyek independen dalam satu repositori: `/backend` menyediakan JSON API dengan Laravel Sanctum dan CORS terkontrol ke origin frontend, sedangkan `/frontend` adalah Vue 3 + Vite + Vue Router berbahasa JavaScript murni yang memanggil API lewat `fetch` standar berdasarkan `VITE_API_BASE_URL`.

**Tech Stack:** Laravel 13 (PHP 8.4), Laravel Sanctum, MySQL/MariaDB (`utf8mb4_unicode_ci`), Pest, Vue 3, Vite, Vue Router, Node native `node:test`.

**Spec:** `docs/superpowers/specs/2026-11-24-laravel-vue-setup-design.md`

## Global Constraints
- Bekerja di branch `beta` (tracking `origin/beta`), tanpa menyentuh `main` dan tanpa `git push` otomatis.
- Pertahankan `README.md` di root repositori tanpa menimpanya.
- Collation database wajib `utf8mb4_unicode_ci` agar kompatibel pada MariaDB 10.4 (XAMPP) maupun MySQL 8.
- Tidak meng-commit `.env`, `vendor/`, `node_modules/`, atau `dist/`.
- Tidak menambah dependensi frontend yang belum diminta (TypeScript, Tailwind CSS, Pinia, Axios).

## Review Focus
1. **MariaDB 10.4 collation incompatibility:** default `utf8mb4_0900_ai_ci` gagal di XAMPP MariaDB 10.4; pastikan `DB_COLLATION=utf8mb4_unicode_ci` dan migrasi benar-benar lulus di MariaDB lokal.
2. **CORS misconfiguration with credentials:** wildcard `*` dengan `supports_credentials => true` ditolak browser; pastikan `allowed_origins` membaca `FRONTEND_URL` dan origin tak dikenal tidak dipantulkan di header CORS (diuji di Pest).
3. **Trailing slash pada `VITE_API_BASE_URL`:** URL seperti `http://localhost:8000/api/` tidak boleh menghasilkan `//health` (diuji di `api.test.js`).
4. **`VITE_API_BASE_URL` kosong/hilang:** gagal cepat dengan error konfigurasi jelas, bukan memanggil `undefined/health` (diuji di `api.test.js`).
5. **Kebocoran file & perubahan tak sengaja:** `README.md` root tidak berubah dan tidak ada `.env`, `vendor/`, `node_modules/`, atau `dist/` yang ter-track di Git.

---

### Task 1: Backend Laravel REST API + MySQL + Sanctum + CORS + Health Check

**Files:**
- Create: `backend/` (Laravel scaffold + Sanctum + `config/cors.php`)
- Modify: `backend/.env`, `backend/.env.example`, `backend/config/database.php`, `backend/config/cors.php`, `backend/routes/api.php`
- Test: `backend/tests/Feature/HealthCheckTest.php`

**Interfaces:**
- Consumes: MySQL/MariaDB lokal di `127.0.0.1:3306` (database `jasa_suruh`).
- Produces:
  - `GET /api/health` -> HTTP `200`, JSON `{"status": "ok"}`.
  - CORS header `Access-Control-Allow-Origin: http://localhost:5173` dan `Access-Control-Allow-Credentials: true` untuk origin `FRONTEND_URL`.

- [ ] **Step 1: Buat database MySQL lokal `jasa_suruh`**
  Run: `& "C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS jasa_suruh CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"`
  Expected: exit 0 tanpa error.

- [ ] **Step 2: Scaffold Laravel API dan instal Sanctum + CORS config**
  Run di root repo: `laravel new backend --database=mysql --pest --no-interaction`
  Lalu di `backend/`:
  - `php artisan install:api --no-interaction`
  - `php artisan config:publish cors`
  Expected: folder `backend/` terbentuk, `routes/api.php` dan `config/cors.php` tersedia.

- [ ] **Step 3: Konfigurasi MySQL (`utf8mb4_unicode_ci`), `.env.example`, dan `config/cors.php`**
  - Set di `backend/.env` dan `backend/.env.example`:
    - `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=jasa_suruh`, `DB_USERNAME=root`, `DB_PASSWORD=`, `DB_COLLATION=utf8mb4_unicode_ci`
    - `FRONTEND_URL=http://localhost:5173`
  - Pastikan `backend/config/database.php` untuk koneksi `mysql` fallback collation memakai `env('DB_COLLATION', 'utf8mb4_unicode_ci')`.
  - Set di `backend/config/cors.php`:
    - `'paths' => ['api/*', 'sanctum/csrf-cookie']`
    - `'allowed_origins' => [env('FRONTEND_URL', 'http://localhost:5173')]`
    - `'supports_credentials' => true`
  - Jalankan `php artisan migrate --force` lalu `php artisan migrate:status`.
  Expected: semua migrasi termasuk `personal_access_tokens` berstatus `Ran`.

- [ ] **Step 4: Write the failing test (`backend/tests/Feature/HealthCheckTest.php`)**
  Tulis 3 tes Pest:
  1. `returns ok status from api health endpoint`: `GET /api/health` -> status 200, exact JSON `['status' => 'ok']`.
  2. `allows cors preflight from configured frontend origin`: `OPTIONS /api/health` dengan header `Origin: http://localhost:5173` dan `Access-Control-Request-Method: GET` -> header `Access-Control-Allow-Origin` bernilai `http://localhost:5173` dan `Access-Control-Allow-Credentials` bernilai `true`.
  3. `does not reflect unknown cors origin`: `OPTIONS /api/health` dengan header `Origin: http://evil.example` dan `Access-Control-Request-Method: GET` -> tidak memiliki `Access-Control-Allow-Origin: http://evil.example`.

- [ ] **Step 5: Run test to verify it fails (RED)**
  Run di `backend/`: `php artisan test tests/Feature/HealthCheckTest.php`
  Expected: FAIL pada `GET /api/health` (status 404 karena route `/api/health` belum dibuat).

- [ ] **Step 6: Implement `GET /api/health` di `backend/routes/api.php` (GREEN)**
  Tambahkan `Route::get('/health', fn () => response()->json(['status' => 'ok']));`.

- [ ] **Step 7: Run full backend test suite**
  Run di `backend/`: `php artisan test`
  Expected: semua tes PASS (0 failures).

- [ ] **Step 8: Commit Task 1**
  Pastikan `git status` tidak memasukkan `backend/.env` atau `backend/vendor/`, dan `README.md` tidak berubah.
  Run: `git add backend && git commit -m "chore(backend): setup Laravel API dengan MySQL, Sanctum, dan CORS"`

---

### Task 2: Frontend Vue 3 + Vite + Vue Router SPA + API Health Check

**Files:**
- Create: `frontend/` (Vue 3 + Vite + Vue Router, JavaScript), `frontend/.env.example`, `frontend/.env`, `frontend/src/lib/api.js`, `frontend/src/lib/api.test.js`, `frontend/src/views/HomeView.vue`
- Modify: `frontend/package.json`, `frontend/index.html`, `frontend/src/App.vue`, `frontend/src/router/index.js`, `frontend/src/assets/main.css`

**Interfaces:**
- Consumes: `GET ${VITE_API_BASE_URL}/health` -> `{"status": "ok"}` dari Task 1.
- Produces:
  - `fetchHealth(baseUrl, fetchImpl = fetch)` di `frontend/src/lib/api.js` mengembalikan `{ status }` atau melempar `Error`.
  - Halaman utama `HomeView.vue` dengan state `loading`, `connected`, `error`, dan tombol `Cek ulang` yang benar-benar memicu pengecekan ulang.

- [ ] **Step 1: Scaffold Vue 3 + Vite + Vue Router (JavaScript)**
  Run di root repo: `npm create vue@latest frontend -- --router --no-typescript --no-jsx --no-pinia --no-vitest --no-playwright --no-eslint --no-prettier` (verifikasi flag aktual jika berbeda) lalu `npm install` di `frontend/`.
  Expected: `frontend/` terbentuk dengan `vue` dan `vue-router` tanpa TypeScript/Pinia/ESLint.

- [ ] **Step 2: Buat `frontend/.env.example` dan `frontend/.env`**
  Isi keduanya dengan `VITE_API_BASE_URL=http://localhost:8000/api` dan pastikan `.env` tercantum di `frontend/.gitignore`.

- [ ] **Step 3: Write the failing test (`frontend/src/lib/api.test.js`)**
  Tambahkan `"test": "node --test src/lib/*.test.js"` di `frontend/package.json` dan tulis 4 tes `node:test`:
  1. Menormalisasi trailing slash (`http://localhost:8000/api/`) -> memanggil `http://localhost:8000/api/health` dan mengembalikan `{ status: 'ok' }`.
  2. Melempar error memuat status HTTP ketika respons bukan 2xx (mis. 500).
  3. Meneruskan error jaringan dari `fetchImpl`.
  4. Melempar error konfigurasi jelas jika `baseUrl` kosong/tidak diset.

- [ ] **Step 4: Run test to verify it fails (RED)**
  Run di `frontend/`: `npm test`
  Expected: FAIL karena `src/lib/api.js` belum ada.

- [ ] **Step 5: Implement `fetchHealth(baseUrl, fetchImpl = fetch)` di `frontend/src/lib/api.js` (GREEN)**
  Validasi `baseUrl` non-kosong, trim trailing slash, panggil `${normalized}/health` dengan header `Accept: application/json`, cek `response.ok`, parse JSON, validasi `data.status`, dan kembalikan `{ status: data.status }`.

- [ ] **Step 6: Run frontend unit tests**
  Run di `frontend/`: `npm test`
  Expected: 4/4 PASS.

- [ ] **Step 7: Bersihkan template bawaan Vue dan buat shell status minimal yang aksesibel**
  - Hapus komponen demo bawaan `create-vue` yang tidak dipakai (`HelloWorld.vue`, `TheWelcome.vue`, `WelcomeItem.vue`, `AboutView.vue`, folder `icons/`).
  - Update `frontend/index.html` (`lang="id"`, `<title>Jasa Suruh</title>`).
  - Update `frontend/src/router/index.js` untuk route `/` -> `HomeView`.
  - Update `frontend/src/App.vue`, `frontend/src/views/HomeView.vue`, dan `frontend/src/assets/main.css`: tampilan minimalis draft tanpa direction (jujur, kontras WCAG AA, landmark `<main>`, satu `<h1>`, fokus keyboard jelas, `cursor: pointer`, state loading/terhubung/error, tombol `Cek ulang` fungsional, tanpa em dash, tanpa data palsu).

- [ ] **Step 8: Verify build dan koneksi live backend <-> CORS**
  - Run di `frontend/`: `npm test` dan `npm run build`. Expected: exit 0 dan output `dist/` terbentuk bersih.
  - Jalankan `php artisan serve --host=127.0.0.1 --port=8000` sementara di `backend/`, kirim request `GET` & preflight `OPTIONS` ke `http://127.0.0.1:8000/api/health` dengan `Origin: http://localhost:5173`, verifikasi HTTP 200 JSON `{"status":"ok"}` dan header CORS, lalu hentikan server.

- [ ] **Step 9: Commit Task 2**
  Verifikasi `git status` tidak memasukkan `.env`, `node_modules/`, atau `dist/`, serta `git diff d453aaf -- README.md` kosong.
  Run: `git add frontend && git commit -m "chore(frontend): setup Vue 3 + Vite + Vue Router dengan cek health API"`
