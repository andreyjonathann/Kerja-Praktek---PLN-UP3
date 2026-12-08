# SIGAP PLN UP3

Dashboard KPI & NKO untuk seluruh bidang PLN UP3 (Jaringan, Transaksi Energi, Niaga, Pemasaran, Keuangan, Pengadaan, K3).

```
Backend/    Laravel 12 + Sanctum — REST API (/api, /api/v1)
  app/Http/Controllers/Api/   satu controller per modul
  app/Services/               kalkulasi NKO, YTD, sinkronisasi target
  database/migrations|seeders skema + data master (idempoten)
  routes/api.php              semua route, dikelompokkan per bidang
Frontend/   React 19 + Vite + Tailwind 4 — SPA, proxy /api → :8000
  src/pages/                  satu folder per modul KPI
  src/components/ui/          komponen bersama + *DetailModal
  src/services/               klien axios per domain
Docs/       PRD, standar UI, database, seeder
```

## Menjalankan

```bash
# Backend
cd Backend
composer install
cp .env.example .env        # isi DB_PASSWORD; atau DB_CONNECTION=sqlite untuk dev
php artisan key:generate
php artisan migrate --seed
php artisan serve           # http://127.0.0.1:8000

# Frontend (terminal lain)
cd Frontend
npm install
npm run dev
```

Login demo: `admin` / `password` (lihat `DatabaseSeeder` untuk user per bidang — **ganti password sebelum produksi**).

## Dokumentasi

| Dokumen | Isi |
|---|---|
| [Docs/PRD.md](Docs/PRD.md) | Tujuan, role, modul, utang teknis |
| [Docs/PATTERN_GUIDE.md](Docs/PATTERN_GUIDE.md) | Standar UI/UX wajib untuk modul KPI |
| [Docs/DATABASE.md](Docs/DATABASE.md) | Setup PostgreSQL & peta struktur data |
| [Docs/SEEDER.md](Docs/SEEDER.md) | Seeder target tahunan |

## Aturan repo

- Jangan commit skrip sekali pakai (`fix*.js`, `check_*.php`), diff, atau dump DB — sudah di-`.gitignore`. Pakai folder `scratch/` (diabaikan git) bila perlu.
- Perubahan skema selalu lewat migrasi baru; jangan edit migrasi yang sudah jalan di produksi.
- Route tulis wajib di dalam grup `auth:sanctum` (lihat header `routes/api.php`).
