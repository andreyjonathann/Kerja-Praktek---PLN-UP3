# Database SIGAP — Setup & Struktur Data

Target produksi: **PostgreSQL** (diuji di PG 16). Dev lokal boleh SQLite. Semua migrasi + seeder diverifikasi jalan di keduanya:
`migrate:fresh --seed` → `db:seed` ×2 (idempoten) → `migrate:reset` → `migrate --seed`.

## 1. Setup

```bash
cd Backend
cp .env.example .env          # isi DB_PASSWORD sendiri
php artisan key:generate
php artisan migrate --seed    # skema (60 tabel) + data master
```

Postgres cepat via Docker:
```bash
docker run -d --name sigap-pg -e POSTGRES_PASSWORD=<pw> -e POSTGRES_DB=kpi_pln_up3 -p 5433:5432 postgres:16-alpine
```

Data master yang diisi `DatabaseSeeder` (aman dijalankan ulang):

| Seeder | Isi | Kunci idempoten |
|---|---|---|
| `DatabaseSeeder` | 9 user demo (password `password` — **ganti di produksi**), periode Jan–Des 2026 | `email`, `(bulan, tahun)` |
| `K3MasterDataSeeder` | 6 kategori, 17 kriteria, 85 level | `code`, `(category_id, code)`, `(criteria_id, level)` |
| `TargetTahunanSeeder` | 44 target KPI | `(bidang, indikator, tahun)` — hanya insert yang belum ada, **tidak menimpa** edit manual |
| `TargetTahunanRatingNegatifSeeder`, `NkoParameterSeeder`, `PengadaanSeeder` | target rating negatif, parameter NKO, contoh pengadaan | — |

## 2. Peta entitas per modul

`*` = tidak nullable. `→` = foreign key. `🔑` = unique key bisnis.

### Inti / NKO
- **periode** — `bulan, tahun, is_active*`
- **target_tahunan** 🔑`(bidang, indikator, tahun)` — `satuan, polaritas*, bobot, target, target_jan … target_des, is_override`
- **rekap_nko** — `periode_id→periode`, `score_<bidang>*` ×6, `total_nko*`
- **nko_parameters** — `parent_id→nko_parameters` (pohon), `nama*, polaritas*, bobot*, urutan*`, soft delete
- **nko_realizations** 🔑`(parameter_id, tahun, bulan)` — `parameter_id→nko_parameters, pic_id→users`, `target_*, realisasi, pencapaian, nilai`, soft delete

### Kinerja generik (`/kinerja/{bidang}`)
- **kinerja_jaringan** — `periode_id→periode`, komponen SAIDI/SAIFI (distribusi terencana/tidak/bencana, transmisi, pembangkit, total), `caidi`, rating negatif, gangguan TM, `nko_score*`
- **kinerja_{aset, transaksi_energi, niaga, pemasaran, keuangan}** — `periode_id→periode`, `data_realisasi` (JSON), `nko_score*`
- **ens_bulanan** — `periode_id*→periode`, komponen ENS

### Jaringan (modul khusus, pola `up3 + tahun + bulan`)
| Realisasi 🔑 | Target 🔑 |
|---|---|
| `gangguan_switching (up3,tahun,bulan)` → `gangguan_switching_details` | `gangguan_switching_targets (up3,tahun)` — switching & trafo |
| `gangguan_trafo (up3,tahun,bulan)` → `gangguan_trafo_details` | ↑ |
| `rpt_gangguans (up3,tahun,bulan)` | `rpt_targets (up3,tahun)` |
| `srdag_realisasis (up3,tahun,bulan)` | `srdag_targets (up3,tahun)` |
| `mvod_realisasis (up3,tahun,bulan,tipe_rct)` | `mvod_targets (up3,tahun)` — SLA GI/JTM/GD |
| `mttr_realisasis (up3,tahun,bulan,jenis_aset)` | `mttr_targets (up3,tahun)` |
| `detail_gangguan_tm_lebih5_mnts` (tanpa unique) | — |

### Transaksi Energi
- **realisasi_p2tl** 🔑`(up3,tahun,bulan)` — kWh & jumlah pelanggan per golongan P1–P4, K2
- **realisasi_ganti_meters** 🔑`(up3,tanggal)` — harian; target di **target_ganti_meter_harians** 🔑`(tanggal)`
- **realisasi_susut_distribusis** 🔑`(up3,tahun,bulan)` — `kwh_netto*, pssd*, kwh_jual_309*, realisasi_persen*`

### Niaga · Pengadaan · Keuangan
- **penghapusan_prr_details** — `tahun*, bulan*, tahap, no_surat, jumlah_pelanggan*, nominal*, file_surat_path`
- **pengadaans** — kontrak: `status*, direksi_pekerjaan*, uraian_pekerjaan*, no_kontrak, rp_kontrak, skko_skki, file_kontrak(_2)`
  - **realisasi_pembayarans** — `pengadaan_id*→pengadaans, input_by→users`, `jenis*, termin_ke*, nilai_realisasi*, status*`
  - **dokumen_pendukungs** — `pengadaan_id*→pengadaans, uploaded_by→users`, `jenis*, urutan_ke*, nomor_dokumen*`
- **pagu_anggarans** — `tahun*, skko_skki*, klasifikasi*, jenis_transaksi*, nominal*`

### K3
- **k3_categories** 🔑`code` → **k3_criteria** (`category_id`) → **k3_criteria_levels** 🔑`(criteria_id, level)`
- **k3_targets** 🔑`(criteria_id, period)` · **k3_assessments** 🔑`(criteria_id, period)` — alur `draft → submitted → approved/revisi`, `submitted_by/approved_by→users`
- **k3_findings** → **k3_finding_progress** (lampiran per progress)
- **k3_activities**

### Sistem
`users` 🔑`username`, 🔑`email` (kolom `role` string, `up3` string) · `notifications → users` · `unit_up3s` 🔑`kode` · `personal_access_tokens` (Sanctum) · tabel spatie `roles/permissions/*` (terpasang, **belum dipakai**) · `cache, jobs, sessions`.

Hampir semua tabel transaksi punya `created_by → users`.

## 3. Konvensi & catatan struktur

1. **Dua pola periode.** Tabel lama memakai `periode_id → periode` (kinerja_*, ens_bulanan, rekap_nko); modul baru memakai kolom `tahun, bulan` langsung. Modul baru: pakai `tahun, bulan` + unique key.
2. **`up3` adalah string**, bukan FK ke `unit_up3s`. Konsisten dengan status single-tenant saat ini.
3. **Belum ada unique key** di: `periode (bulan, tahun)`, `kinerja_* (periode_id)`, `ens_bulanan (periode_id)`, `k3_criteria (category_id, code)`. Duplikat dimungkinkan; dashboard menanganinya dengan pola `id = null` untuk baris agregat. Menambah unique key di sini butuh pengecekan duplikat di DB produksi dulu.
4. Migrasi `2026_12_08_000001_resync_target_tahunan_id_sequence` memperbaiki sequence `target_tahunan.id` di PostgreSQL yang tertinggal karena seeder lama (insert target baru sebelumnya gagal `duplicate key`). Jalankan `php artisan migrate` di setiap DB pg yang sudah ada.
