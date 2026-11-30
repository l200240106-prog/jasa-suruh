# Jasa Suruh
Semua perubahan pada tahap ini masih di taruh di beta (main hanya untuk deployment)
## Deskripsi
Project aplikasi Jasa Suruh berbasis website.

## Anggota Kelompok
- Atnan
- Rifki
- Tasya

## Tujuan
Membangun aplikasi untuk membantu pengguna
mencari layanan jasa.
# Suruhin

Dokumentasi proyek Suruhin: alur proses, peta halaman, pembagian tugas, ERD database, dan relasi antar-tabel.

## Daftar Isi

1. [Alur Proses](#alur-proses)
2. [Peta Halaman](#peta-halaman)
3. [Pembagian Tugas](#pembagian-tugas)
4. [ERD Database](#erd-database)
5. [Relasi Antar-Tabel](#relasi-antar-tabel)

# Alur Proses

Dari landing page sampai pesanan selesai dan diulas.

```mermaid
flowchart TD
    subgraph S1["1. Persiapan akun & freelancer"]
        A1[Landing page] --> A2[Daftar akun dengan NIM]
        A2 --> A3["Masuk (email atau NIM)"]
        A3 --> A4[Daftar jadi freelancer: bio & foto]
        A4 --> A5[Admin memverifikasi freelancer]
        A5 --> A6[Pilih keahlian & harga mulai]
        A6 --> A7[Upload portofolio, nyalakan siap disuruh]
    end

    subgraph S2["2. Pesan sampai sepakat"]
        B1[Buat pesanan: kategori, titik, budget] --> B2[Filter kategori & ketersediaan]
        B2 --> B3[Prioritaskan yang sepi job, acak yang setara]
        B3 --> B4[Lihat 5 rekomendasi: profil, rating, portofolio]
        B4 --> B5[Pilih freelancer, mulai chat]
        B5 --> B6["Nego harga via chat (customer & freelancer)"]
        B6 --> B7{Sepakat?}
        B7 -. tidak, pilih lain .-> B4
    end

    subgraph S3["3. Dikerjakan sampai selesai"]
        C1[Harga dikunci, pekerjaan dimulai] --> C2[Kerjakan & perbarui status]
        C2 --> C3[Lacak status pesanan]
        C3 --> C4[Konfirmasi selesai & bayar]
        C4 --> C5[Beri rating & ulasan]
        C5 --> C6[Rating & beban job diperbarui]
        C6 --> C7([Selesai])
    end

    A7 --> B1
    B7 -- ya --> C1

    classDef customer fill:#d4d4d4,stroke:#999,color:#000
    classDef freelancer fill:#6fcf6f,stroke:#4a4,color:#000
    classDef sistem fill:#66aaee,stroke:#36c,color:#000
    classDef admin fill:#a99af0,stroke:#76c,color:#000
    class A1,A2,A3,B1,B4,B5,B6,B7,C3,C4,C5,C7 customer
    class A4,A6,A7,C2 freelancer
    class B2,B3,C1,C6 sistem
    class A5 admin
```

**Admin, kapan saja:** kelola kategori & harga minimal · atur biaya layanan & batas job · pantau pesanan & sebaran job.

**Warna kotak:** abu-abu = tamu & customer · hijau = freelancer · biru = sistem · ungu = admin.

# Peta Halaman

### Publik

| Halaman | Route |
|---------|-------|
| Landing page | `/` |
| Daftar akun | `/daftar` |
| Masuk | `/masuk` |

Setelah masuk, menu tampil sesuai peran.

### Customer

| Halaman | Route |
|---------|-------|
| Beranda: pilih kategori | `/beranda` |
| Buat pesanan | `/pesan` |
| Rekomendasi freelancer | `/pesanan/{id}/rekomendasi` |
| Profil freelancer | `/profil-freelancer/{id}` |
| Pesanan saya | `/pesanan` |
| Profil saya | `/profil` |
| Titik tersimpan | `/titik` |

Alur: Beranda → Buat pesanan → Rekomendasi freelancer → Profil freelancer → Chat nego harga.

### Bersama (dibuka customer dan freelancer dari pesanan yang sama)

| Halaman | Route |
|---------|-------|
| Chat nego harga | `/nego/{id}` |
| Detail & lacak pesanan | `/pesanan/{id}` |
| Beri ulasan (customer) | `/pesanan/{id}/ulasan` |

Alur: Chat nego harga → Detail & lacak pesanan → Beri ulasan.

### Freelancer

| Halaman | Route |
|---------|-------|
| Daftar jadi freelancer | `/freelancer/daftar` |
| Keahlian & harga mulai | `/freelancer/keahlian` |
| Portofolio | `/freelancer/portofolio` |
| Dasbor & status siap | `/freelancer` |
| Riwayat & penghasilan | `/freelancer/riwayat` |

Alur: Daftar jadi freelancer → Keahlian → Portofolio → Dasbor → Chat nego harga.

### Admin

| Halaman | Route |
|---------|-------|
| Ringkasan | `/admin` |
| Pengguna | `/admin/pengguna` |
| Verifikasi freelancer | `/admin/verifikasi` |
| Kategori jasa | `/admin/kategori` |
| Semua pesanan | `/admin/pesanan` |
| Sebaran job | `/admin/sebaran-job` |
| Tempat umum | `/admin/tempat` |
| Pengaturan | `/admin/pengaturan` |

# Pembagian Tugas

## 1. Yaya — akun, profil & lokasi

**Tabel database:** `users`, `freelancer_profiles`, `places`, `settings`

| No. | Fitur | Tugas dan Tanggung Jawab | Pengguna |
|-----|-------|--------------------------|----------|
| 1 | Autentikasi | Registrasi menggunakan NIM, login menggunakan email atau NIM, logout, dan ganti password. | Semua |
| 2 | Profil Pengguna | Melihat dan mengubah nama, program studi, nomor WhatsApp, dan foto profil. | Semua |
| 3 | Pendaftaran Freelancer | Membuat profil freelancer berisi bio dan foto dengan status awal pending. | Customer |
| 4 | Status Freelancer | Mengaktifkan atau menonaktifkan status "Siap Disuruh" dan mengatur posisi. | Freelancer |
| 5 | Manajemen Pengguna | Melihat, mencari, memfilter, mengubah peran, memblokir, mengaktifkan, dan menghapus pengguna. | Admin |
| 6 | Verifikasi Freelancer | Menyetujui, menolak, atau menangguhkan freelancer (pending, approved, suspended). | Admin |
| 7 | Titik Tersimpan | Menambah, melihat, mengubah, dan menghapus titik lokasi milik sendiri. | Customer |
| 8 | Tempat Umum | Mengelola data tempat umum seperti kampus dan stasiun. | Admin |
| 9 | Pengaturan Sistem | Mengatur biaya layanan, batas job aktif, dan batas tingkat prioritas. | Admin |
| 10 | Kerangka Bersama | Membuat layout, navbar berdasarkan peran, serta middleware admin dan freelancer. | Sistem |

## 2. Atnan — kategori, keahlian & rekomendasi

**Tabel database:** `categories`, `freelancer_categories`, `portfolios`, `order_recommendations`

| No. | Fitur | Tugas dan Tanggung Jawab | Pengguna |
|-----|-------|--------------------------|----------|
| 1 | Kategori Jasa | Menambah, melihat, mengubah nama dan harga minimal, mengaktifkan, menonaktifkan, serta menghapus kategori yang belum digunakan. | Admin |
| 2 | Keahlian Freelancer | Memilih kategori keahlian, mengisi harga mulai dan pengalaman, serta mengubah atau menghapus keahlian. | Freelancer |
| 3 | Portofolio | Menambah, melihat, mengubah, dan menghapus portofolio berupa judul, deskripsi, gambar, dan tautan. | Freelancer |
| 4 | Profil Publik Freelancer | Menampilkan bio, keahlian, rating, portofolio, dan ulasan freelancer. | Customer |
| 5 | Algoritma Rekomendasi | Memfilter berdasarkan kategori dan ketersediaan, menentukan tingkat prioritas, melakukan pengacakan, serta menyimpan lima rekomendasi teratas. | Sistem |
| 6 | Halaman Rekomendasi | Menampilkan lima rekomendasi freelancer setelah pesanan dibuat dan menyediakan pilihan freelancer lain. | Customer |
| 7 | Laporan Sebaran Job | Menampilkan jumlah job per freelancer setiap bulan dan freelancer yang belum mendapatkan pekerjaan. | Admin |

## 3. Rifki — pesanan, nego & ulasan

**Tabel database:** `orders`, `negotiations`, `messages`, `reviews`

| No. | Fitur | Tugas dan Tanggung Jawab | Pengguna |
|-----|-------|--------------------------|----------|
| 1 | Pemesanan Jasa | Membuat pesanan berisi kategori, deskripsi, titik pengambilan/pengantaran, dan anggaran. Melihat, mengubah selama status open, dan membatalkan pesanan. | Customer |
| 2 | Negosiasi & Chat | Memulai negosiasi, mengirim pesan dan tawaran harga, menerima atau menolak tawaran, serta menutup negosiasi jika gagal atau melewati batas waktu. | Customer, Freelancer |
| 3 | Mulai Pekerjaan | Menyimpan `agreed_price` dan freelancer terpilih ketika tawaran diterima, kemudian mengubah status menjadi `in_progress`. | Sistem |
| 4 | Dashboard Freelancer | Menampilkan negosiasi masuk, pekerjaan aktif, riwayat pekerjaan, dan penghasilan. | Freelancer |
| 5 | Status Pekerjaan | Mengubah status pekerjaan dari `in_progress` menjadi `delivering` hingga `completed`. | Freelancer |
| 6 | Ulasan & Rating | Memberikan rating dan komentar setelah pekerjaan selesai, memastikan ulasan hanya diberikan sekali per pesanan, serta memperbarui `rating_avg` dan `completed_count`. | Customer |
| 7 | Pengawasan Pesanan | Melihat seluruh pesanan, memfilter berdasarkan status, melihat detail termasuk isi chat, dan membatalkan pesanan bermasalah. | Admin |


# ERD Database

12 tabel, dibagi per orang. Relasi ditulis sebagai FK → nama tabel. Semua tabel juga punya `created_at` dan `updated_at`.

## Yaya — akun, profil & lokasi

**users**

| Kolom | Tipe & Keterangan |
|-------|-------------------|
| id | bigint, PK |
| name | varchar |
| email | varchar, unik |
| nim | varchar(12), unik |
| prodi | varchar |
| phone | varchar |
| password | varchar, hash |
| role | user / admin |
| remember_token | varchar, null |

**freelancer_profiles**

| Kolom | Tipe & Keterangan |
|-------|-------------------|
| id | bigint, PK |
| user_id | FK → users, unik |
| bio | text |
| photo | varchar, path foto |
| status | pending / approved / suspended |
| is_available | boolean, siap disuruh |
| lat | decimal(10,7) |
| lng | decimal(10,7) |
| position_name | varchar |
| rating_avg | decimal(3,2) |
| rating_count | int |
| completed_count | int, job selesai |

**places**

| Kolom | Tipe & Keterangan |
|-------|-------------------|
| id | bigint, PK |
| user_id | FK → users, null = umum |
| name | varchar |
| address | varchar, null |
| lat | decimal(10,7) |
| lng | decimal(10,7) |

**settings**

| Kolom | Tipe & Keterangan |
|-------|-------------------|
| key | varchar, PK |
| value | varchar |

Contoh key: `platform_fee`, `max_active_jobs`, `tier_1_max`, `tier_2_max`, `nego_timeout_minutes`.

## Atnan — kategori, keahlian & rekomendasi

**categories**

| Kolom | Tipe & Keterangan |
|-------|-------------------|
| id | bigint, PK |
| name | varchar, unik |
| min_price | int, batas bawah nego |
| is_active | boolean |

**freelancer_categories**

| Kolom | Tipe & Keterangan |
|-------|-------------------|
| id | bigint, PK |
| freelancer_profile_id | FK → freelancer_profiles |
| category_id | FK → categories |
| start_price | int, acuan, null |
| experience | varchar, null |

Unik: `freelancer_profile_id` + `category_id`.

**portfolios**

| Kolom | Tipe & Keterangan |
|-------|-------------------|
| id | bigint, PK |
| freelancer_profile_id | FK → freelancer_profiles |
| category_id | FK → categories, null |
| title | varchar |
| description | text |
| image_path | varchar |
| link_url | varchar, null |

**order_recommendations**

| Kolom | Tipe & Keterangan |
|-------|-------------------|
| id | bigint, PK |
| order_id | FK → orders |
| freelancer_profile_id | FK → freelancer_profiles |
| priority_tier | tinyint, 0 = paling atas |
| rank | tinyint, urutan 1–5 |
| load_count | int, job 30 hari |
| status | shown / chosen / skipped |

## Rifki — pesanan, nego & ulasan

**orders**

| Kolom | Tipe & Keterangan |
|-------|-------------------|
| id | bigint, PK |
| customer_id | FK → users |
| category_id | FK → categories |
| freelancer_profile_id | FK, null sampai sepakat |
| description | text |
| pickup_name | varchar |
| pickup_lat, pickup_lng | decimal(10,7) |
| dropoff_name | varchar |
| dropoff_lat, dropoff_lng | decimal(10,7) |
| distance_km | decimal(6,1) |
| budget | int, null |
| agreed_price | int, null sampai sepakat |
| platform_fee | int |
| status | open / negotiating / in_progress / delivering / completed / cancelled |
| started_at | timestamp, null |
| completed_at | timestamp, null |
| cancelled_at | timestamp, null |

**negotiations**

| Kolom | Tipe & Keterangan |
|-------|-------------------|
| id | bigint, PK |
| order_id | FK → orders |
| freelancer_profile_id | FK → freelancer_profiles |
| status | open / agreed / failed |
| last_offer | int, null |
| last_offer_by | FK → users, null |
| agreed_price | int, null |
| closed_at | timestamp, null |

**messages**

| Kolom | Tipe & Keterangan |
|-------|-------------------|
| id | bigint, PK |
| negotiation_id | FK → negotiations |
| sender_id | FK → users |
| type | text / offer / accept / reject |
| body | text, null |
| offer_amount | int, diisi bila offer |
| read_at | timestamp, null |

**reviews**

| Kolom | Tipe & Keterangan |
|-------|-------------------|
| id | bigint, PK |
| order_id | FK → orders, unik |
| freelancer_profile_id | FK → freelancer_profiles |
| customer_id | FK → users |
| rating | tinyint, 1–5 |
| comment | text, null |

# Relasi Antar-Tabel

| Tabel Induk | Relasi | Tabel Anak | Lewat Kolom | Saat Induk Dihapus |
|-------------|--------|------------|-------------|--------------------|
| users | 1 : 0..1 | freelancer_profiles | user_id (unik) | cascade |
| users | 1 : N | places | user_id (null = umum) | cascade |
| users | 1 : N | orders | customer_id | restrict |
| users | 1 : N | messages | sender_id | restrict |
| users | 1 : N | reviews | customer_id | restrict |
| users | 1 : N | negotiations | last_offer_by | set null |
| freelancer_profiles | 1 : N | freelancer_categories | freelancer_profile_id | cascade |
| categories | 1 : N | freelancer_categories | category_id | cascade |
| freelancer_profiles | 1 : N | portfolios | freelancer_profile_id | cascade |
| categories | 1 : N | portfolios | category_id (opsional) | set null |
| categories | 1 : N | orders | category_id | restrict |
| freelancer_profiles | 1 : N | orders | freelancer_profile_id | restrict |
| orders | 1 : N | order_recommendations | order_id | cascade |
| freelancer_profiles | 1 : N | order_recommendations | freelancer_profile_id | cascade |
| orders | 1 : N | negotiations | order_id | cascade |
| freelancer_profiles | 1 : N | negotiations | freelancer_profile_id | restrict |
| negotiations | 1 : N | messages | negotiation_id | cascade |
| orders | 1 : 0..1 | reviews | order_id (unik) | cascade |
| freelancer_profiles | 1 : N | reviews | freelancer_profile_id | restrict |

**Catatan:**

- **freelancer_profiles ↔ categories** adalah many-to-many lewat `freelancer_categories`: satu freelancer punya banyak keahlian, satu kategori punya banyak freelancer.
- **orders ↔ freelancer_profiles** baru terisi setelah nego sepakat; sebelumnya kosong (null).
- Satu pesanan bisa punya beberapa nego (satu per freelancer yang dicoba), tapi hanya satu yang berstatus `agreed`.
- `settings` tidak berelasi dengan tabel lain, dibaca lewat `key`.
- **Saat induk dihapus** = aturan foreign key di migration: cascade ikut terhapus, restrict penghapusan ditolak, set null kolomnya dikosongkan.
