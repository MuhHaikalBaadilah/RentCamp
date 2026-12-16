# RentCamp - Sistem Penyewaan Alat Camping

Aplikasi web full-stack berbasis **Laravel 12 + Vue 3 + Tailwind CSS v4** untuk manajemen penyewaan perlengkapan camping (kategori, barang, penyewa, transaksi sewa, pengembalian, denda keterlambatan, dan ringkasan operasional).

## Struktur Utama

- `app/`, `routes/`, `database/`, `config/` — Backend REST API Laravel + Sanctum + Eloquent ORM
- `resources/js/` — Frontend Vue 3 berbasis komponen SFC (`components/`, `views/`, `App.vue`, `api.js`, `utils.js`)
- `resources/css/app.css` & `resources/views/app.blade.php` — Tailwind CSS v4 & entry shell Vite
- `tests/Unit/` & `tests/Feature/` — Automated testing PHPUnit

## Prasyarat

- PHP >= 8.2 dan Composer
- Node.js >= 22 dan npm

## Instalasi & Menjalankan Secara Lokal

```cmd
composer install
copy .env.example .env
php artisan key:generate
type nul > database\database.sqlite
php artisan migrate:fresh --seed
npm install
npm run build
```

*(Jika menggunakan MySQL/MariaDB, sesuaikan konfigurasi `DB_*` di `.env` sebelum menjalankan `php artisan migrate:fresh --seed`.)*

### Menjalankan Development Server (1 Perintah)

```cmd
npm run dev
```

Perintah di atas menjalankan `php artisan serve` (`http://127.0.0.1:8000`) dan `vite` HMR secara bersamaan. Buka `http://127.0.0.1:8000` di browser.

## Akun Uji Dummy (Seeder)

Semua akun uji menggunakan password `password`:

| Role | Email | Hak Akses |
| :--- | :--- | :--- |
| `admin` | `admin@rentcamp.test` | Kelola kategori, barang, penyewa, penyewaan, pengembalian, ringkasan |
| `petugas` | `petugas@rentcamp.test` | Kelola penyewa, penyewaan, pengembalian, ringkasan, baca katalog |
| `customer` | `customer@rentcamp.test` | Baca katalog, buat penyewaan sendiri, lihat riwayat penyewaan sendiri |

## Ringkasan Endpoint API (`/api/*`)

- **Publik:** `POST /api/auth/register`, `POST /api/auth/login`
- **Semua Role (`auth:sanctum`):**
  - `POST /api/auth/logout`
  - `GET /api/categories`, `GET /api/categories/{id}`
  - `GET /api/items`, `GET /api/items/{id}`
  - `GET /api/rentals`, `POST /api/rentals`, `GET /api/rentals/{id}`
- **Admin (`role:admin`):**
  - `POST/PUT/DELETE /api/categories`
  - `POST/PUT/DELETE /api/items` (`409` jika barang pernah disewa)
- **Admin & Petugas (`role:admin,petugas`):**
  - `GET /api/dashboard/summary`
  - `GET/POST/PUT/DELETE /api/renters`
  - `PATCH /api/rentals/{id}/return` (`409` jika sudah dikembalikan)

## Optimasi Query (Pencegahan N+1)

- `CategoryController::index()` menggunakan `Category::withCount('items')`.
- `ItemController::index()` dan `show()` menggunakan eager loading `with('category')` / `load('category')`.
- `RentalController::index()` dan `show()` menggunakan eager loading `with(['renter', 'items.item'])`.

## Pengujian

```cmd
php artisan test
```

Cakupan test:
- **Unit Test:** `RentalBusinessRulesTest`, `ModelRelationsTest`
- **Feature Test:** `AuthAndRbacTest`, `CatalogCrudTest`, `RentalFlowTest`, `RenterAndDashboardTest`
