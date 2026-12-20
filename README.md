# LaundryKu — Tugas Besar PWL (Laravel 12 + MySQL)

Aplikasi manajemen laundry kiloan: pelanggan, paket, transaksi, antar-jemput, dan pembayaran.

## Cara pasang

```bash
composer create-project laravel/laravel laundryku
cd laundryku
```

1. Salin **seluruh isi folder ini** ke dalam folder `laundryku` (timpa file yang sama, misalnya `routes/web.php`, `app/Models/User.php`, `tests/TestCase.php`).
2. Buat database kosong `laundryku` di MySQL, lalu ubah `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laundryku
DB_USERNAME=root
DB_PASSWORD=
```

3. Jalankan:

```bash
php artisan migrate:fresh --seed
npm install
npm run build        # atau: npm run dev (saat pengembangan)
php artisan serve
```

Buka http://127.0.0.1:8000

| Akun | Email | Password |
|---|---|---|
| Admin | admin@laundryku.test | password |
| Kasir | kasir@laundryku.test | password |

> Jika sebelumnya sudah menjalankan `php artisan make:model ... -m`, hapus migration dan model hasil generate tersebut agar tidak dobel.

## Pengujian otomatis

```bash
php artisan test
```
Memakai SQLite in-memory (`phpunit.xml` bawaan Laravel), jadi tidak menyentuh database MySQL. Butuh ekstensi PHP `pdo_sqlite`.

## Hak akses

| Fitur | Admin | Kasir |
|---|---|---|
| Dashboard | ✔ (termasuk pendapatan & jumlah pengguna) | ✔ |
| CRUD Paket | ✔ | lihat saja |
| CRUD Pelanggan | ✔ | ✔ |
| Buat transaksi, ubah status, tandai lunas | ✔ | ✔ |
| Hapus transaksi | ✔ | ✘ |
| Kelola pengguna | ✔ | ✘ |

Pembatasan dilakukan di server lewat `Gate::define('admin')` + middleware `can:admin` (lihat `routes/web.php`), bukan hanya menyembunyikan tombol.

## Aturan bisnis yang diterapkan

- Berat minimal 1 kg; total dihitung di server (`berat × harga paket`).
- `price_per_kg` disalin ke transaksi, jadi perubahan harga paket tidak mengubah transaksi lama.
- Paket nonaktif tidak bisa dipilih untuk transaksi baru.
- Layanan antar-jemput otomatis membuat `delivery_orders` (alamat wajib); ambil sendiri tidak.
- Status laundry berjalan berurutan: menunggu → diproses → selesai → diambil.
- Laundry hanya bisa berstatus **diambil** jika pembayaran sudah **lunas**.
- Pembayaran transfer hanya bisa ditandai lunas jika ada bukti.
- Antar harus setelah jemput.
- Pelanggan, paket, dan pengguna yang sudah dipakai transaksi tidak bisa dihapus (FK `RESTRICT`).
- Bukti bayar disimpan di `storage/app/private/bukti-bayar` (disk `local`, privat) dan dibuka lewat route yang dilindungi login.

## Pemetaan ke pedoman tugas besar

| Persyaratan | Lokasi |
|---|---|
| Login/logout | `AuthController`, `resources/views/auth/login.blade.php` |
| Authorization 2 role | `AppServiceProvider` (Gate), `routes/web.php` |
| Dashboard dari database | `DashboardController` |
| 2 modul CRUD | `CustomerController`, `PackageController` (+ `UserController`) |
| Transaksi | `TransactionController` |
| 4+ tabel berelasi, migration, FK | `database/migrations/*` (5 tabel) |
| Eloquent relationship | `app/Models/*` |
| Validasi | `rules()` / `validate()` di setiap controller |
| Search & filter | `index()` pada Transaction, Customer, Package, User |
| Pagination | `paginate(10)->withQueryString()` |
| Upload file | `payment_proof` (validasi jpg/png/pdf, maks 2 MB, disk privat) |
| Testing | `tests/Feature/*` |

## ERD

```mermaid
erDiagram
    USERS ||--o{ TRANSACTIONS : mencatat
    CUSTOMERS ||--o{ TRANSACTIONS : memiliki
    PACKAGES ||--o{ TRANSACTIONS : digunakan
    TRANSACTIONS ||--o| DELIVERY_ORDERS : memiliki
```

## Git & deployment

```bash
git init && git add . && git commit -m "feat: LaundryKu"
```
`.env` sudah masuk `.gitignore` bawaan Laravel; jangan di-commit.

Produksi: `APP_ENV=production`, `APP_DEBUG=false`, lalu
```bash
composer install --no-dev --optimize-autoloader
npm run build
php artisan migrate --force
php artisan db:seed --force   # hanya sekali, lalu ganti password akun seeder
php artisan optimize
```
