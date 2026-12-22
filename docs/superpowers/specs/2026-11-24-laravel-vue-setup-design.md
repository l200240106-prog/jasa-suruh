# Desain Setup Proyek Jasa Suruh (Laravel API + Vue SPA + MySQL)

## Intent & Tujuan
Menyiapkan fondasi proyek web **Jasa Suruh** (tim: Atnan, Rifki, Tasya) pada branch `beta` menggunakan backend **Laravel REST API** dengan **MySQL** dan frontend **Vue.js SPA** yang terpisah dalam satu repositori agar pengembangan fitur dapat langsung dimulai.

## Goals, Non-Goals, & Anti-Goals
- **Goals:**
  - Proyek Laravel API di `/backend` terhubung ke MySQL lokal dengan Sanctum (`routes/api.php`) dan konfigurasi CORS untuk frontend lokal.
  - Proyek Vue 3 + Vite + Vue Router di `/frontend` siap memanggil API backend.
  - Verifikasi dasar: migrasi Laravel ke MySQL berhasil, endpoint `GET /api/health` lulus tes Pest, dan build produksi Vue (`npm run build`) sukses.
- **Non-Goals:**
  - Belum membangun fitur bisnis (login/register UI, layanan jasa, pemesanan, dsb.).
  - Belum menambahkan library tambahan yang belum diminta (Tailwind CSS, Pinia, Axios, ESLint/Prettier kompleks).
  - Belum menjalankan `git push` otomatis ke `origin/beta` tanpa permintaan.
- **Anti-Goals:**
  - Menimpa `README.md` di root repo.
  - Membuat branch baru bernama `Beta` yang berbeda huruf besar-kecil dari `origin/beta`.
  - Meng-commit file sensitif/hasil build (`.env`, `vendor/`, `node_modules/`, `dist/`).

## Constraints
- Branch kerja: `beta` (tracking `origin/beta`).
- Environment lokal terverifikasi: PHP 8.4.27 (`pdo_mysql` aktif), Composer 2.8.12, Laravel Installer 5.18.0, Node v22.17.0, dan XAMPP MariaDB `10.4.32-MariaDB` aktif di `127.0.0.1:3306` (`root`, tanpa password).
- Collation database harus kompatibel lintas MariaDB 10.4 (XAMPP) dan MySQL 8 (`utf8mb4_unicode_ci`), bukan `utf8mb4_0900_ai_ci`.

## Approaches Considered
1. **Laravel Vue Starter Kit + Auth (Inertia):** Satu proyek Laravel dengan Inertia + Vue 3 + TypeScript + shadcn-vue + auth bawaan. Cepat untuk monorepo, namun mengikat frontend ke Inertia dan TypeScript.
2. **Laravel Vue Starter Kit tanpa Auth (Inertia):** Sama seperti opsi 1 tanpa scaffolding auth. Lebih bersih, namun tetap terikat Inertia.
3. **Dipisah: Laravel API (`/backend`) + Vue SPA (`/frontend`) — Dipilih:** Backend murni JSON API dan frontend SPA independen. Trade-off: perlu konfigurasi CORS/Sanctum dan menjalankan dua server saat development, tetapi memberi pemisahan tegas antara API dan UI (dipilih langsung oleh user bersama MySQL).

## Keputusan User
- Stack: **Laravel** + **Vue.js**.
- Arsitektur: **Opsi 3** (`/backend` Laravel API + `/frontend` Vue SPA).
- Database: **MySQL**.
- Branch target: **`beta`** (mengikuti `origin/beta`).

## Usulan Builder (Dapat Dikoreksi)
- **Backend (`/backend`):**
  - Scaffolding: `laravel new backend --database=mysql --pest --no-interaction`, lalu `php artisan install:api`.
  - Database lokal: `jasa_suruh` (`DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=jasa_suruh`, `DB_USERNAME=root`, `DB_PASSWORD=`, collation `utf8mb4_unicode_ci`).
  - CORS: publikasikan `config/cors.php` dengan `allowed_origins` mencakup `http://localhost:5173` (via env `FRONTEND_URL`) dan `supports_credentials => true` untuk kesiapan Sanctum.
  - Verifikasi: endpoint `GET /api/health` + 1 Pest feature test.
- **Frontend (`/frontend`):**
  - Scaffolding: Vue 3 + Vite + **Vue Router** menggunakan **JavaScript** polos (tanpa TypeScript, Pinia, Axios, atau Tailwind dulu — menggunakan `fetch` standar).
  - Konfigurasi API: `.env.example` & `.env` dengan `VITE_API_BASE_URL=http://localhost:8000/api` plus panggilan minimal `/api/health` di halaman awal untuk memverifikasi koneksi API.
- **Root repo:** Pertahankan `README.md` yang sudah ada.
