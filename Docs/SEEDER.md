# Dokumentasi Seeder Target Tahunan (KPI)

## Mengapa kita butuh seeder ini?
Database aplikasi ini membutuhkan 21 indikator target tahunan agar dashboard (SAIDI, SAIFI, ENS, Niaga, Pemasaran, dll) dapat beroperasi dan menghitung pencapaian dengan benar. Jika target kosong, grafik dan kartu KPI akan menampilkan peringatan.

## Kapan harus dijalankan?
- Saat Anda baru pertama kali melakukan clone project ke mesin lokal.
- Saat ada penambahan indikator KPI baru di Google Sheet `MASTER_DATA`.
- Jika database Anda terhapus/di-reset.

## Cara Menjalankan
Buka terminal di dalam folder `Backend/` dan jalankan perintah:

```bash
php artisan db:seed --class=TargetTahunanSeeder
```

## Apakah Aman Dijalankan Berkali-kali? (Idempotent)
**Ya.** Seeder memakai `insertOrIgnore` dengan kunci unik `(bidang, indikator, tahun)`:
- Target yang belum ada → **dibuat**.
- Target yang sudah ada (termasuk yang sudah diubah lewat Panel Kelola Target) → **dibiarkan, tidak ditimpa**.

Untuk *mengganti* nilai target yang sudah ada, ubah lewat Panel Kelola Target, bukan lewat seeder.

Lihat juga `Docs/DATABASE.md` untuk setup database dan peta struktur data.
