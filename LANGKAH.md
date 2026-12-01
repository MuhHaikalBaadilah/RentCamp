# Langkah Habib: Database
Branch: `feature/database` | Urutan: **PERTAMA** (semua bagian lain bergantung ke tabel dan model)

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

Buat branch:
```
git checkout -b feature/database
```

## C. Salin file bagianmu
```
xcopy "C:\LOKASI\RentCamp_Pembagian\Habib" . /E /Y /I
if not exist docs mkdir docs
move README_TUGAS.md docs\habib.md
```
(`/Y` menimpa file yang sama; itu memang disengaja.)

## D. Rapikan migration token (penting)
`php artisan install:api` di repo dasar sudah membuat satu migration `...create_personal_access_tokens_table.php`, dan zip juga membawa satu. Kalau dua-duanya ada, `migrate` gagal ("table already exists").
```
dir database\migrations
```
Kalau ada **dua** file `create_personal_access_tokens_table.php`, hapus satu (misalnya yang tanggalnya `2026_12_...`, bukan yang `2026_11_26_...`).

## E. Uji
```
php artisan migrate:fresh --seed
php artisan tinker --execute="echo App\Models\Category::count().' '.App\Models\Item::count().' '.App\Models\User::count();"
```
Hasil yang benar: `5 20 3` (5 kategori, 20 barang, 3 akun uji). Cek relasi:
```
php artisan tinker --execute="echo App\Models\Item::first()->category->name;"
```
Buka `docs\ERD_RentCamp.png` dan cocokkan dengan 6 tabel: users, categories, items, renters, rentals, rental_items. Perbarui ERD kalau ada yang tidak sama.

## Kirim ke GitHub
```
git status
git add .
git commit -m "feat(database): migration, seeder, model, ERD"
git push -u origin feature/database
```
Lalu buka repo di GitHub, klik **Compare & pull request**, tujuan `main`, judul sama dengan pesan commit, dan minta Haikal me-review.

Setelah PR ter-merge, beri tahu tim: Sahrul dan Danang bisa mulai.
Kalau `git push` ditolak atau ada konflik: `git pull origin main`, selesaikan konflik di VS Code, `git add .`, `git commit`, lalu `git push` lagi.
