# Tugas Sahrul
Branch: `feature/auth-rbac`

## Tanggung jawab
Login, registrasi, 3 role (admin, petugas, customer), middleware role, hashing, CSRF (cek ke dosen; API token Sanctum stateless).

## Bagian routes/api.php
- auth/register, auth/login, auth/logout
- grup middleware `auth:sanctum` dan `role:...`

## Yang diserahkan
- Bagian berjalan di lokal (`php artisan migrate:fresh --seed`)
- Request bagian ini lulus di Postman (sukses dan gagal)
- Dikerjakan lewat commit dan pull request di branch di atas
