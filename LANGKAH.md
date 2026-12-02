# Langkah Reski: Proses Penyewaan dan Pemantauan Stok
Branch: `feature/rental-process` | Urutan: setelah PR Habib, Sahrul, dan Resource Danang ter-merge (tidak perlu menunggu Haikal)

## A. Persiapan (sekali saja)
1. Pastikan sudah terpasang: Git, PHP 8.2+, Composer.
2. Terima undangan collaborator: cek email GitHub atau buka https://github.com/MuhHaikalBaadilah/RentCamp/invitations lalu klik Accept.
3. Atur identitas Git (pakai email yang sama dengan akun GitHub):
```
git config --global user.name "Nama Kamu"
git config --global user.email "emailgithub@contoh.com"
```
4. Ekstrak `RentCamp_Pembagian.zip`. Di bawah, ganti `C:\LOKASI\RentCamp_Pembagian` dengan lokasi folder hasil ekstrak.

## B. Clone dan siapkan project
```
git clone https://github.com/MuhHaikalBaadilah/RentCamp.git
cd RentCamp
composer install
copy .env.example .env
php artisan key:generate
type nul > database\database.sqlite
```
Kalau sudah pernah clone, cukup `git checkout main` lalu `git pull origin main`.

Ambil `main` terbaru lalu buat branch:
```
git checkout main
git pull origin main
git checkout -b feature/rental-process
```

## C. Salin file bagianmu
```
xcopy "C:\LOKASI\RentCamp_Pembagian\Reski" . /E /Y /I
if not exist docs mkdir docs
move README_TUGAS.md docs\reski.md
```
(`/Y` menimpa file yang sama; itu memang disengaja.)

Pastikan `routes/api.php` sudah memuat route `rentals` (index, store, show, return) dan `dashboard/summary`. Kalau belum, ambil barisnya dari `C:\LOKASI\RentCamp_Pembagian\_Bersama\routes\api.php`.

## D. Uji (Postman)
```
php artisan migrate:fresh --seed
php artisan serve
```
- `POST /api/rentals`: stok cukup 201 dan stok berkurang; stok tidak cukup atau barang `rusak`: 422
- Total biaya = qty x tarif harian x lama sewa (minimal 1 hari), dihitung server
- `PATCH /api/rentals/{id}/return` (admin/petugas): 200, stok pulih hanya untuk barang kondisi `baik`; terlambat ada denda; pengembalian kedua kali: 422
- Customer hanya melihat penyewaannya sendiri; akses milik orang lain: 403
- `GET /api/dashboard/summary`: 200 untuk admin/petugas, 403 untuk customer; ada daftar stok menipis
- Denda (`FINE_PERCENT` = 50%) dan batas stok menipis (`LOW_STOCK_LIMIT` = 3) adalah asumsi di kode; konfirmasi ke dosen, ubah nilainya kalau berbeda.

## Kirim ke GitHub
```
git status
git add .
git commit -m "feat(rental): penyewaan, pengembalian, dashboard stok"
git push -u origin feature/rental-process
```
Lalu buka repo di GitHub, klik **Compare & pull request**, tujuan `main`, judul sama dengan pesan commit, dan minta Haikal me-review.


Kalau `git push` ditolak atau ada konflik: `git pull origin main`, selesaikan konflik di VS Code, `git add .`, `git commit`, lalu `git push` lagi.
