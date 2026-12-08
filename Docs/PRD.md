# PRD — SIGAP PLN (Sistem Informasi & Gawai Analitik Performa) UP3

**Status:** Living document — reflects the system as implemented, reverse-engineered from codebase (Sept 2026).
**Owner:** Bidang Jaringan / PLN UP3 development team.
**Related docs:** `PATTERN_GUIDE.md` (UI/UX standard for Bidang Jaringan modules), `SEEDER.md` (target seeding), `DATABASE.md` (DB setup & data structure).

---

## 1. Purpose & Background

PLN UP3 runs multiple operational bidang (divisions) — Jaringan, Transaksi Energi, Niaga, Pemasaran, Keuangan, Pengadaan/Aset, and K3 — each tracking its own monthly/annual KPIs against yearly targets to compute **NKO (Nilai Kinerja Operasional)**. Before this system, KPI data collection and target tracking were manual (spreadsheets), causing:

- No single source of truth for realization vs. target across bidang.
- Delayed visibility into underperforming indicators.
- No audit trail for who entered/changed operational data.

**SIGAP PLN** is a web dashboard that centralizes KPI input, target management, and visualization for all bidang in one UP3, with role-based data entry and read-only dashboards for oversight.

## 2. Goals

1. Give every bidang a dedicated module to input monthly realization data for its KPIs.
2. Compute achievement (realization vs. target) and roll it into an overall NKO score automatically — no manual spreadsheet math.
3. Enforce who can write which data via roles, while keeping dashboards viewable by everyone logged in.
4. Let users export any table/chart to Excel/PDF for offline reporting to PLN Pusat/Wilayah.
5. Provide a consistent, predictable UI pattern so new KPI modules can be added without re-deciding UX each time (`PATTERN_GUIDE.md`).

### Non-Goals

- Multi-UP3 tenancy is not fully built — `DEFAULT_UP3 = 'UP3 Kebon Jeruk'` is currently hardcoded as the frontend default; `unit-up3` API exists but the system is effectively single-tenant today.
- No mobile app — desktop-first responsive web only.
- No offline mode — requires live connection to the Laravel API.

## 3. Users & Roles

Roles are string values on `users.role`, enforced ad-hoc per-endpoint (no central policy/gate table). Defined in `Frontend/src/context/AuthContext.jsx`:

| Role | Scope | Write access |
|---|---|---|
| `admin` | Full system | Everything |
| `admin_k3` | K3 module oversight | K3 targets, assessments, approvals |
| `pic_jaringan` | Bidang Jaringan | SAIDI, SAIFI, ENS, Gangguan (TM/Switching/Trafo), Rating Negatif, RPT G, SRDAG, MVOD, MTTR |
| `pic_transaksi_energi` | Transaksi Energi | P2TL, Ganti Meter, Susut Distribusi |
| `pic_niaga` | Niaga | Niaga/PRR (penghapusan piutang) |
| `pic_pemasaran` | Pemasaran | Pemasaran KPIs |
| `pic_keuangan` | Keuangan | Pagu anggaran (SKKI/SKKO), realisasi pembayaran, dokumen kontrak |
| `pic_pengadaan` | Pengadaan/Aset | Pengadaan (procurement) records — enforced server-side by `RestrictPengadaanWrites` middleware |
| `pic_k3` | K3 | K3 activities, findings, assessments |
| `pic_aset` | Aset | (module present in role list; limited backend coverage found) |
| `perencanaan` | Read-only across all bidang | **Blocked from all writes** by `BlockPerencanaanWrites` middleware (403 on any POST/PUT/PATCH/DELETE except logout) |
| (any authenticated user, no PIC match) | Viewer | Dashboards visible; Edit/Delete buttons hidden per `PATTERN_GUIDE.md` §4 |

**Status (audit Des 2026):** anonymous writes to `/kinerja/{bidang}` are closed (401), and most controllers do have in-controller role checks. **Still without any role check:** `NiagaPrrController`, `RealisasiPembayaranController`, `NkoParameterController`, `Api/K3FindingController`, `Api/K3ActivityController`, `UnitUp3Controller`.

~~Known gap (historical):~~ role-to-write-access mapping for most bidang (Jaringan, Niaga, Pemasaran, Keuangan, K3) is enforced only in the **frontend** (`bidangMap[user?.role]` checks disabling buttons) — the backend `Kinerja` write endpoints have no role middleware, relying on `block_perencanaan` alone. Only Pengadaan has a real backend role guard. This is a real authorization gap, not just a UI nicety — a `perencanaan` non-role but non-PIC-matching authenticated user, or a curl request with a valid Sanctum token, can currently write to bidang endpoints they shouldn't. **Flagged as security debt (see §9).**

The former frontend `switchRole()` demo function and `FALLBACK_USERS` no-password login were removed (Des 2026).

## 4. Core Concepts

- **Bidang** — a division (jaringan, transaksi_energi, niaga, pemasaran, keuangan, pengadaan, k3).
- **Indikator** — a specific KPI inside a bidang (e.g., SAIDI, SAIFI within jaringan).
- **Target Tahunan** — the annual target for a `(bidang, indikator, tahun)` triple, seeded via `TargetTahunanSeeder` (21 indicators) and editable per month through the "Kelola Target" panel. Supports `resetToAuto` to revert manual overrides.
- **Realisasi** — monthly/periodic actual value entered by the PIC for an indikator.
- **NKO (Nilai Kinerja Operasional)** — aggregate score derived from realization vs. target across indicators, surfaced via `/nko/summary` and `nko-parameters`/`nko-realizations` CRUD.
- **Periode** — month/year scoping used across nearly every read/write endpoint.

## 5. Functional Modules

### 5.1 Bidang Jaringan (Network) — reference implementation, see `PATTERN_GUIDE.md`

| Module | Realization input | Target mgmt | Detail modal | Delete | Status |
|---|---|---|---|---|---|
| SAIDI | ✅ (`InputKinerjaSaidi`) | ✅ | ✅ (baseline: `KinerjaDetailModal.jsx`) | ✅ | Baseline — do not modify without approval |
| SAIFI | ✅ (`InputSaifi`) | ✅ | ✅ | ✅ | Matches baseline |
| ENS (Energi Tidak Tersalurkan) | ✅ (`InputEns`) | ✅ | ✅ (`EnsDetailModal`) | verify | Modal extracted — re-check PATTERN_GUIDE checklist |
| Gangguan TM (<5 / >5 menit) | ✅ | ✅ | ✅ (`DetailGangguanTmKurang5Modal`, lebih-5 variant) | ⚠️ Missing for one variant | Medium debt |
| Gangguan Switching / Trafo | ✅ | ✅ | ✅ | ✅ | Non-standard button colors (medium debt) |
| Rating Negatif | ✅ | ✅ | ✅ | ✅ | 80% compliant, button color deviation |
| RPT G (Gangguan) | ✅ (inline form in modal) | ✅ | ✅ (`RptDetailModal`) | ✅ (SweetAlert2, flagged deviation) | Functional, cleanup pending |
| SRDAG | ✅ | ✅ | ✅ (`SrdagDetailModal`) | verify | Modal exists — re-check checklist |
| MVOD | ✅ | ✅ | ✅ (`MvodDetailModal`) | verify | Modal exists — re-check checklist |
| MTTR Siaga 1 | ✅ | ✅ | ✅ (`MttrDetailModal`) | ✅ | Complete |

### 5.2 Transaksi Energi

- **P2TL** — realization input + dashboard (`RealisasiP2tlController`).
- **Ganti Meter** — realization input, dashboard, and a separate **daily** dashboard/target (`dashboard-harian`, `target-ganti-meter-harian`), suggesting this KPI is tracked at finer granularity than others.
- **Susut Distribusi** — realization input + dashboard.

### 5.3 Niaga

- **Penghapusan PRR** (piutang ragu-ragu) — header + detail breakdown records, independently editable/deletable at the detail level.

### 5.4 Pemasaran, Keuangan

- **Pemasaran** — KPI input/dashboard (`KinerjaController` generic `bidang` param covers this and other simple bidang).
- **Keuangan** — most complex non-Jaringan module:
  - Pagu Anggaran (SKKI/SKKO budget ceilings) — write restricted to `pic_keuangan`.
  - Realisasi Pembayaran per kontrak (tied to a `pengadaan` record) — payments and supporting documents (upload/delete).
  - Summary dashboard aggregating payment realization.

### 5.5 Pengadaan (Procurement)

- CRUD for procurement/contract records with status transitions (`updateStatus`), file attachments (multi-file, deletable by index), and budget ceiling (`pagu-anggaran`) linkage.
- **Only role with a real backend authorization gate** (`RestrictPengadaanWrites` — must be `pic_pengadaan`).

### 5.6 K3 (Keselamatan & Kesehatan Kerja)

The most workflow-heavy module — not just CRUD:

- **Assessment lifecycle:** draft → `submit` → `approve`/`revisi`, both per-item and bulk (`bulk/submit`, `bulk/approve`, `bulk/revisi`).
- **Categories & targets** scoped by `(tahun, semester)`.
- **Findings (temuan):** independent CRUD with a `status` state machine (`changeStatus`) and a **progress log** per finding, each progress entry supporting file attachments (add/delete).
- **Activities (kegiatan K3):** separate CRUD, not tied to assessments.
- **NKO contribution:** `nko-summary/{tahun}/{semester}` and `category-summary/{code}/{tahun}/{semester}` feed K3's score into overall NKO.
- Seeded via `K3MasterDataSeeder`/`K3MasterSeeder` (master categories/criteria) — must run once per fresh clone.

### 5.7 Cross-cutting

- **Overview / Home dashboard** — aggregated KPI cards + charts across bidang.
- **NKO / Trend NKO** — score trends over time, custom parameter weighting (`nko-parameters` CRUD).
- **Notifications** — list, mark-one-read, mark-all-read (`NotificationController`).
- **Unit UP3** — `apiResource` CRUD, currently underused given single-tenant default.
- **Admin panel** — user/target management (implied by `pages/Admin`, `TargetTahunanController`).

## 6. Non-Functional Requirements

| Area | Requirement | Current implementation |
|---|---|---|
| Auth | Token-based API auth | Laravel Sanctum only (no-password fallback login removed Des 2026) |
| Data integrity | One canonical record per (bidang, indikator, periode) | `TargetTahunan::updateOrCreate` keyed on `bidang+indikator+tahun`; idempotent seeding |
| Auditability | Track who changed what | `KpiLog` relation exists on `User` model; coverage across all write endpoints not verified |
| Export | Offline reporting | ExcelJS + jsPDF/jspdf-autotable + html-to-image (chart-to-image export) client-side, no server-generated reports |
| Performance | Dashboard loads fast for a single UP3's monthly data | No caching layer observed; acceptable at current data volume (single UP3, monthly granularity) |
| Consistency | UI predictable across 50+ modules | `PATTERN_GUIDE.md` defines the contract; compliance tracked per-module (§9 of that doc) |

## 7. Technical Architecture

**Stack:** React 19 + Vite 8 + TailwindCSS 4 + Radix UI (frontend) · Laravel 12 + PHP 8.2 + Sanctum + spatie/laravel-permission (backend) · SQLite (dev).

```
Frontend (SPA)                     Backend (Laravel API)
├─ pages/<Module>/index.jsx   ──▶  routes/api.php
│   └─ <Module>DetailModal.jsx     ├─ Controllers/Api/<Module>Controller
├─ services/*.js (axios)           ├─ Middleware: auth:sanctum,
├─ context/{Auth,Theme,Filter}     │   block_perencanaan, RestrictPengadaanWrites
└─ components/ui (shared)          ├─ Models/ (Eloquent, 1 per KPI table)
                                   └─ database/migrations + seeders
```

- Generic bidang traffic (simple KPIs) flows through one shared `KinerjaController@{index,store,destroy}` keyed by `{bidang}` route param, reading/writing `KinerjaJaringan`/`KinerjaPemasaran`/`KinerjaKeuangan` etc.
- Complex bidang (Gangguan Switching, RPT G, SRDAG, MVOD, MTTR, P2TL, Ganti Meter, Susut Distribusi, Pengadaan, Keuangan, K3) each get a **dedicated controller** with their own target/dashboard/detail endpoints — this is intentional per-domain complexity, not inconsistency.
- Read endpoints for `/targets` and `/kinerja/{bidang}` are **intentionally duplicated** both inside and outside the `auth:sanctum` group (routes/api.php lines 46–54 vs. 187–191) — dashboards must render for logged-out/public views. This duplication is deliberate, not dead code, but should be commented in the routes file to prevent future "cleanup" from breaking public dashboards.

## 8. Standing UI/UX Contract (see `PATTERN_GUIDE.md` for full detail)

Every KPI module in Bidang Jaringan must:
1. Extract its detail view into `<Module>DetailModal.jsx` (never inline in `index.jsx`).
2. Accept standardized props: `open`, `onOpenChange`, `rowData`, `year`, `onSuccess` (SAIDI/SAIFI's legacy `onDeleteSuccess`/`titlePrefix`/`isCumulative` are grandfathered, not a pattern to copy).
3. Use blue `#2563eb` (Edit2, 16px) / red `#dc2626` (Trash2, 16px) outline buttons — no per-module custom colors for actions.
4. Hide (not disable) Edit/Delete when `user.role === 'viewer'` or `rowData.id` is null (aggregated row).
5. Confirm deletion via custom in-modal state UI — never `window.confirm()` or SweetAlert2 (RPT G's SweetAlert2 usage is a recorded, tolerated exception, not a template).
6. On successful submit: toast → `onSuccess()`/`fetchData()` → close modal. No manual page reload.
7. Backend `dashboard()` responses return `id` only for single-record rows, `null` for aggregated rows: `'id' => $monthData->count() == 1 ? $monthData->first()->id : null`.

New modules default to **inline edit forms inside the modal** (RPT G pattern), not separate edit pages (legacy SAIDI/SAIFI pattern).

## 9. Known Gaps & Technical Debt

**High priority**
- **Backend authorization gap:** add role checks to the 6 controllers listed in §3.
- Rotate the DB password that was committed in `.env.example` and the PostgreSQL dump that lived in git history (purge history with `git filter-repo`).
- Change the 9 demo users' password (`password`) before production.

**Done (Des 2026):** anonymous `/kinerja` writes closed · fallback login & `switchRole` removed · seeders idempotent, pg id sequence fixed · ENS/SRDAG/MVOD/MTTR modals exist · root fix-scripts, dumps, dead controllers and unreachable frontend files removed.

**Medium priority**
- Gangguan TM: add delete for the variant currently missing it.
- Gangguan Switching: migrate action-button colors to the blue/red standard.
- Migrate RPT G's SweetAlert2 delete confirmation to the standard custom-state UI.

**Low priority**
- Rating Negatif: align button colors with standard.
- `pic_aset` role exists in the frontend role list without clearly corresponding backend-protected endpoints — confirm scope or remove.
- Backend has 20 feature/unit tests (1 failing: `GangguanSwitchingTest` — `persen_vs_target` null); no frontend tests. Add tests for role-gated write paths.
- Frontend lint: ~750 issues, incl. 19 `react-hooks/rules-of-hooks` (real bugs). Bundle is one 3.3 MB chunk — add `React.lazy` per route.

## 10. Success Metrics

- 100% of Bidang Jaringan modules meet the `PATTERN_GUIDE.md` checklist (currently: 2/10 fully compliant baseline, 4 high-priority modules incomplete).
- Zero unauthorized cross-bidang writes (post-fix for §9's authorization gap).
- All 21 seeded KPI targets have non-null monthly values for the active year (no "target missing" warnings on dashboards).
- Export (Excel/PDF) succeeds for every dashboard table without manual data massaging.

## 11. Open Questions

1. Should `perencanaan` and viewer-only users ever get write access to anything, or is read-only permanent by design?
2. Is multi-UP3 support (beyond the hardcoded `DEFAULT_UP3`) an actual near-term requirement, or should `unit-up3` CRUD be deprioritized?

---
*Generated from static analysis of the codebase (routes/api.php, AuthContext.jsx, PATTERN_GUIDE.md, models, migrations, middleware) — verify against current backend business logic before treating any "known gap" as confirmed without a code owner's sign-off.*
