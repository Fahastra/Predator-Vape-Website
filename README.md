# Predator Vape Store — Sistem Informasi Manajemen Inventaris Toko Vape (FEFO)

Sistem informasi manajemen inventaris dan kasir tunai berbasis web untuk toko vape dengan metode **FEFO (*First-Expired, First-Out*)**, peringatan dini kedaluwarsa **6 bulan bertingkat**, perhitungan **HPP aktual berbasis batch (*Actual Batch Costing*)**, **Katalog Stok Real-Time** untuk pelanggan, dan **Audit Trail** menyeluruh.

---

## Tech Stack & Arsitektur

- **Backend:** Laravel 13 (PHP 8.3–8.5) — *Clean Modular Layered Architecture* (`Controllers` → `FormRequests & Policies` → `Domain Services` → `Pragmatic Repositories` → `Eloquent Models` + `Readonly DTOs` + `Backed Enums`).
- **Frontend:** Inertia.js v3 + Vue 3 (TypeScript) + Tailwind CSS v4 + `reka-ui` (`shadcn-vue` primitives) + Lucide Icons + Ziggy.
- **Database:** MySQL 8.0+ (`InnoDB`) dengan *Unified Batch Architecture*, indeks komposit FEFO (`idx_fefo_allocation`), constraint `CHECK (qty_remaining <= qty_initial)`, serta *pessimistic row locking* (`SELECT ... FOR UPDATE`).
- **Zona Waktu Operasional:** `Asia/Jakarta` (WIB / UTC+7).
- **Package Utama:**
  - `spatie/laravel-permission` (RBAC multi-role & permission granular)
  - `spatie/laravel-activitylog` (Audit Trail *append-only* dengan diff `old` vs `attributes` + IP & User-Agent)
  - `barryvdh/laravel-dompdf` (Cetak struk tunai & ekspor laporan PDF)
  - `openspout/openspout` (Ekspor laporan Excel `.xlsx` multi-sheet hemat memori)
  - `pestphp/pest` (Automated Feature & Unit Testing)

---

## Hak Akses Multi-Role (RBAC)

| Modul / Fitur | Admin | Manager | Pelanggan / Publik |
| :--- | :---: | :---: | :---: |
| **Katalog Produk Real-Time (Stok Layak Jual)** | Lihat | Lihat | Publik tanpa login + Login opsional |
| **Dashboard & Notifikasi Kedaluwarsa ≤ 6 Bulan** | Operasional | Eksekutif (Full KPI Profit) | — |
| **Master Produk, Kategori, Merek, Supplier, Pelanggan** | CRUD (Soft Delete) | Read-Only | Profil Pribadi (jika login) |
| **Pembelian (*Stock-In* per Batch) & Void Bersyarat** | Create, Read, Void | Read-Only | — |
| **Kasir Penjualan FEFO (*Stock-Out* Tunai `Paid`) & Void** | Create, Read, Struk PDF, Void | Read-Only | Riwayat Pribadi (jika login) |
| **Saldo Awal Stok, Stock Opname & Expired Write-Off** | Create, Read | Read-Only | — |
| **Laporan Pembelian & Penjualan (PDF & Excel)** | View & Export *(tanpa HPP/Laba)* | View & Export *(dengan HPP/Laba)* | — |
| **Laporan Laba & Rugi (HPP & Kerugian Stok)** | **403 (Khusus Manager)** | Full View, PDF & Excel | — |
| **Audit Trail & Diff Viewer (*Append-Only*)** | **403 (Khusus Manager)** | Full Read & Filter Diff | — |

---

## Fitur Kunci & Aturan Bisnis

1. **Unified Batch FEFO & FIFO:**
   - Produk `has_expiry = true` (*Liquid*, *Prefilled Pod*) wajib mengisi `expired_date > hari ini WIB` saat masuk dan otomatis dipotong **FEFO** (`expired_date ASC, received_at ASC, id ASC`).
   - Produk `has_expiry = false` (*Device*, *Coil*, *Kapas*, *Empty Cartridge*) memaksa `expired_date = NULL` dan otomatis dipotong **FIFO** (`received_at ASC, id ASC`).
   - *Hard-Block Expired:* Batch dengan `expired_date <= hari ini WIB` tidak pernah muncul sebagai stok layak jual di kasir maupun katalog pelanggan.
2. **Kasir POS FEFO & Multi-Batch Split:**
   - Menampilkan **Live Panduan Ambil Rak** secara real-time sebelum transaksi disimpan.
   - Pemotongan multi-batch atomik dengan urutan kunci `product_id ASC` + `SELECT ... FOR UPDATE`.
   - Pembayaran tunai (`Cash`) berstatus `Paid` tanpa kolom diskon (harga mengikuti Master Produk).
3. **Notifikasi Kedaluwarsa Otomatis 6 Bulan (Anti-Spam):**
   - Command `php artisan inventory:check-expiring-batches` berjalan otomatis setiap hari pukul **08:00 WIB** dengan eskalasi 4 tier (`6_months` → `3_months` → `1_month` → `expired`).
4. **Actual Batch Costing (HPP & Laba Rugi):**
   - HPP dihitung eksak dari `sale_item_batches.cogs_subtotal` lintas harga modal batch, dikurangi beban kerugian stok (`expired_write_off`, `damaged`, `opname_deficit`).

---

## Panduan Instalasi Lokal (Windows / XAMPP)

### 1. Prasyarat
- PHP `8.3 – 8.5` dengan ekstensi aktif di `php.ini`:
  ```ini
  extension=pdo_mysql
  extension=pdo_sqlite
  extension=gd
  extension=intl
  extension=mbstring
  extension=zip
  ```
- Composer `2.x`
- Node.js `20.11+` & npm
- MySQL `8.0+` / MariaDB (XAMPP)

### 2. Setup Proyek
```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

### 3. Konfigurasi Database MySQL
Buat database `vapevault_fefo` di MySQL/phpMyAdmin, sesuaikan `.env`:
```env
APP_NAME="Predator Vape Store"
APP_TIMEZONE=Asia/Jakarta
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=vapevault_fefo
DB_USERNAME=root
DB_PASSWORD=
```

Jalankan migrasi & seeder awal:
```powershell
php artisan migrate --seed
npm run build
```

### 4. Menjalankan Aplikasi Lokal
```powershell
# Terminal 1: Web Server Laravel
php artisan serve

# Terminal 2 (opsional saat development frontend HMR):
npm run dev

# Terminal 3 (opsional untuk menguji scheduler otomatis lokal):
php artisan schedule:work
```

**Akun Demo Default Seeder** *(password awal: `password`)*:
- **Admin:** `admin@vapevault.test`
- **Manager:** `manager@vapevault.test`
- **Pelanggan:** `pelanggan@vapevault.test`

---

## Pengujian Otomatis & Quality Check

```powershell
# Menjalankan seluruh test suite Pest (SQLite in-memory + N+1 Lazy Load Guard)
php vendor/pestphp/pest/bin/pest

# Validasi TypeScript Vue 3
npm run typecheck

# Build aset produksi Vite
npm run build

# Pemeriksaan gaya kode PHP (Laravel Pint)
php vendor/bin/pint --test

# Memindai batch kedaluwarsa secara manual
php artisan inventory:check-expiring-batches
```

---

## Panduan Deployment Produksi

1. Set variabel `.env` produksi:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://domain-toko-anda.com
   APP_TIMEZONE=Asia/Jakarta
   SESSION_SECURE_COOKIE=true
   ```
2. Install dependensi produksi & kompilasi aset:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
3. Daftarkan **Cron Job** pada server produksi untuk menjalankan Laravel Scheduler (notifikasi kedaluwarsa harian 08:00 WIB):
   ```cron
   * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
   ```
4. Pastikan backup harian otomatis database MySQL (`mysqldump --single-transaction vapevault_fefo`) aktif untuk menjaga arsip transaksi dan *Audit Trail*.
