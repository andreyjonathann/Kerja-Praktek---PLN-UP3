<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GangguanTmController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RatingNegatifController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DataJaringanController;
use App\Http\Controllers\Api\GangguanSwitchingController;
use App\Http\Controllers\Api\K3ActivityController;
use App\Http\Controllers\Api\K3Controller;
use App\Http\Controllers\Api\K3FindingController;
use App\Http\Controllers\Api\KinerjaController;
use App\Http\Controllers\Api\MttrController;
use App\Http\Controllers\Api\MvodController;
use App\Http\Controllers\Api\NiagaPrrController;
use App\Http\Controllers\Api\NkoController;
use App\Http\Controllers\Api\NkoParameterController;
use App\Http\Controllers\Api\NkoRealizationController;
use App\Http\Controllers\Api\PaguAnggaranController;
use App\Http\Controllers\Api\PengadaanController;
use App\Http\Controllers\Api\RealisasiGantiMeterController;
use App\Http\Controllers\Api\RealisasiP2tlController;
use App\Http\Controllers\Api\RealisasiSusutDistribusiController;
use App\Http\Controllers\Api\RptGangguanController;
use App\Http\Controllers\Api\SrdagController;
use App\Http\Controllers\Api\TargetGantiMeterHarianController;
use App\Http\Controllers\Api\TargetTahunanController;
use App\Http\Controllers\Api\UnitUp3Controller;
use App\Http\Controllers\Api\Keuangan\KeuanganDashboardController;
use App\Http\Controllers\Api\Keuangan\PaguAnggaranController as KeuanganPaguController;
use App\Http\Controllers\Api\Keuangan\RealisasiPembayaranController;
use App\Http\Middleware\RestrictPengadaanWrites;

/*
| Aturan akses:
|  - Publik (tanpa login): login, GET /targets, GET /kinerja/{bidang}  → dashboard publik, JANGAN dihapus.
|  - Semua route lain butuh auth:sanctum. Route tulis juga memakai block_perencanaan.
|  - Jangan pernah mendaftarkan POST/PUT/DELETE di luar grup auth (lihat audit Des 2026).
|  - Frontend memanggil /kinerja & /targets dengan DAN tanpa prefix /v1 — keduanya harus ada.
*/

// ── Publik ──────────────────────────────────────────────────────────────────
Route::post('/auth/login', [AuthController::class, 'login']);
Route::get('/targets', [TargetTahunanController::class, 'index']);
Route::get('/kinerja/{bidang}', [KinerjaController::class, 'index']);

Route::get('/user', fn (Request $request) => $request->user())->middleware('auth:sanctum');

// ── Auth, notifikasi, NKO, kinerja generik (tanpa prefix) ───────────────────
Route::middleware(['auth:sanctum', 'block_perencanaan'])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);

    Route::get('/nko-parameters', [NkoParameterController::class, 'index']);
    Route::post('/nko-parameters', [NkoParameterController::class, 'store']);
    Route::put('/nko-parameters/{id}', [NkoParameterController::class, 'update']);
    Route::delete('/nko-parameters/{id}', [NkoParameterController::class, 'destroy']);

    Route::get('/nko-realizations', [NkoRealizationController::class, 'index']);
    Route::post('/nko-realizations', [NkoRealizationController::class, 'store']);
    Route::delete('/nko-realizations/{id}', [NkoRealizationController::class, 'destroy']);

    Route::post('/kinerja/{bidang}', [KinerjaController::class, 'store']);
    Route::delete('/kinerja/{bidang}', [KinerjaController::class, 'destroy']);
});

Route::middleware('api')->group(function () {

    // ── /v1 — modul per bidang ──────────────────────────────────────────────
    Route::prefix('v1')->middleware(['auth:sanctum', 'block_perencanaan'])->group(function () {

        // Jaringan — Gangguan Switching & Trafo
        Route::get('/gangguan-switching', [GangguanSwitchingController::class, 'indexSwitching']);
        Route::post('/gangguan-switching', [GangguanSwitchingController::class, 'storeSwitching']);
        Route::put('/gangguan-switching/{id}', [GangguanSwitchingController::class, 'updateSwitching']);
        Route::delete('/gangguan-switching/{id}', [GangguanSwitchingController::class, 'destroySwitching']);
        Route::get('/gangguan-trafo', [GangguanSwitchingController::class, 'indexTrafo']);
        Route::post('/gangguan-trafo', [GangguanSwitchingController::class, 'storeTrafo']);
        Route::put('/gangguan-trafo/{id}', [GangguanSwitchingController::class, 'updateTrafo']);
        Route::delete('/gangguan-trafo/{id}', [GangguanSwitchingController::class, 'destroyTrafo']);
        Route::get('/gangguan-switching-trafo', [GangguanSwitchingController::class, 'indexGabungan']);
        Route::post('/gangguan-switching/detail', [GangguanSwitchingController::class, 'storeKejadianSwitching']);
        Route::put('/gangguan-switching/detail/{id}', [GangguanSwitchingController::class, 'updateKejadianSwitching']);
        Route::delete('/gangguan-switching/detail/{id}', [GangguanSwitchingController::class, 'destroyKejadianSwitching']);
        Route::post('/gangguan-trafo/detail', [GangguanSwitchingController::class, 'storeKejadianTrafo']);
        Route::put('/gangguan-trafo/detail/{id}', [GangguanSwitchingController::class, 'updateKejadianTrafo']);
        Route::delete('/gangguan-trafo/detail/{id}', [GangguanSwitchingController::class, 'destroyKejadianTrafo']);
        Route::get('/gangguan-switching/targets', [GangguanSwitchingController::class, 'indexTargets']);
        Route::post('/gangguan-switching/targets', [GangguanSwitchingController::class, 'storeTargets']);
        Route::get('/gangguan-switching/dashboard', [GangguanSwitchingController::class, 'dashboard']);

        // Jaringan — RPT Gangguan
        Route::get('/rpt-gangguan', [RptGangguanController::class, 'index']);
        Route::post('/rpt-gangguan', [RptGangguanController::class, 'store']);
        Route::put('/rpt-gangguan/{id}', [RptGangguanController::class, 'update']);
        Route::delete('/rpt-gangguan/{id}', [RptGangguanController::class, 'destroy']);
        Route::get('/rpt-gangguan/dashboard', [RptGangguanController::class, 'dashboard']);
        Route::get('/rpt-gangguan/targets', [RptGangguanController::class, 'indexTargets']);
        Route::post('/rpt-gangguan/targets', [RptGangguanController::class, 'storeTargets']);

        // Jaringan — SRDAG
        Route::get('/srdag', [SrdagController::class, 'index']);
        Route::post('/srdag', [SrdagController::class, 'store']);
        Route::put('/srdag/{id}', [SrdagController::class, 'update']);
        Route::delete('/srdag/{id}', [SrdagController::class, 'destroy']);
        Route::get('/srdag/dashboard', [SrdagController::class, 'dashboard']);
        Route::get('/srdag/targets', [SrdagController::class, 'indexTargets']);
        Route::post('/srdag/targets', [SrdagController::class, 'storeTargets']);

        // Jaringan — MVOD
        Route::get('/mvod', [MvodController::class, 'index']);
        Route::post('/mvod', [MvodController::class, 'store']);
        Route::put('/mvod/{id}', [MvodController::class, 'update']);
        Route::delete('/mvod/{id}', [MvodController::class, 'destroy']);
        Route::get('/mvod/dashboard', [MvodController::class, 'dashboard']);
        Route::get('/mvod/targets', [MvodController::class, 'targets']);
        Route::post('/mvod/targets', [MvodController::class, 'storeTargets']);

        // Jaringan — MTTR Siaga 1
        Route::get('/mttr', [MttrController::class, 'index']);
        Route::post('/mttr', [MttrController::class, 'store']);
        Route::put('/mttr/{id}', [MttrController::class, 'update']);
        Route::delete('/mttr/{id}', [MttrController::class, 'destroy']);
        Route::get('/mttr/dashboard', [MttrController::class, 'dashboard']);
        Route::get('/mttr/targets', [MttrController::class, 'targets']);
        Route::post('/mttr/targets', [MttrController::class, 'storeTargets']);

        // Transaksi Energi — P2TL
        Route::get('/p2tl', [RealisasiP2tlController::class, 'index']);
        Route::get('/p2tl/dashboard', [RealisasiP2tlController::class, 'dashboard']);
        Route::post('/p2tl', [RealisasiP2tlController::class, 'store']);
        Route::put('/p2tl/{id}', [RealisasiP2tlController::class, 'update']);
        Route::delete('/p2tl/{id}', [RealisasiP2tlController::class, 'destroy']);

        // Transaksi Energi — Ganti Meter
        Route::get('/ganti-meter', [RealisasiGantiMeterController::class, 'index']);
        Route::get('/ganti-meter/dashboard', [RealisasiGantiMeterController::class, 'dashboard']);
        Route::get('/ganti-meter/dashboard-harian', [RealisasiGantiMeterController::class, 'dashboardHarian']);
        Route::post('/ganti-meter', [RealisasiGantiMeterController::class, 'store']);
        Route::put('/ganti-meter/{id}', [RealisasiGantiMeterController::class, 'update']);
        Route::delete('/ganti-meter/{id}', [RealisasiGantiMeterController::class, 'destroy']);

        // Transaksi Energi — Susut Distribusi
        Route::get('/susut-distribusi', [RealisasiSusutDistribusiController::class, 'index']);
        Route::get('/susut-distribusi/dashboard', [RealisasiSusutDistribusiController::class, 'dashboard']);
        Route::post('/susut-distribusi', [RealisasiSusutDistribusiController::class, 'store']);
        Route::put('/susut-distribusi/{id}', [RealisasiSusutDistribusiController::class, 'update']);
        Route::delete('/susut-distribusi/{id}', [RealisasiSusutDistribusiController::class, 'destroy']);

        // Pengadaan / Kontrak — tulis hanya pic_pengadaan
        Route::get('/pengadaan/dashboard', [PengadaanController::class, 'dashboard']);
        Route::get('/pengadaan', [PengadaanController::class, 'index']);
        Route::get('/pengadaan/{id}', [PengadaanController::class, 'show']);
        Route::get('/pagu-anggaran', [PaguAnggaranController::class, 'index']);
        Route::middleware(RestrictPengadaanWrites::class)->group(function () {
            Route::post('/pengadaan', [PengadaanController::class, 'store']);
            Route::put('/pengadaan/{id}', [PengadaanController::class, 'update']);
            Route::patch('/pengadaan/{id}/status', [PengadaanController::class, 'updateStatus']);
            Route::delete('/pengadaan/{id}', [PengadaanController::class, 'destroy']);
            Route::delete('/pengadaan/{id}/file/{fileIndex}', [PengadaanController::class, 'deleteFile']);
            Route::post('/pagu-anggaran', [PaguAnggaranController::class, 'store']);
            Route::delete('/pagu-anggaran/{id}', [PaguAnggaranController::class, 'destroy']);
        });

        // Niaga — Penghapusan PRR
        Route::get('/niaga/penghapusan', [NiagaPrrController::class, 'getPenghapusan']);
        Route::post('/niaga/penghapusan', [NiagaPrrController::class, 'storePenghapusan']);
        Route::get('/niaga/penghapusan/detail', [NiagaPrrController::class, 'getPenghapusanDetail']);
        Route::put('/niaga/penghapusan/detail/{id}', [NiagaPrrController::class, 'updatePenghapusanDetail']);
        Route::delete('/niaga/penghapusan/detail/{id}', [NiagaPrrController::class, 'destroyPenghapusanDetail']);

        // Keuangan — pembayaran kontrak & pagu SKKI/SKKO (tulis pagu: pic_keuangan, dicek di controller)
        Route::get('/keuangan/summary', [KeuanganDashboardController::class, 'getSummary']);
        Route::get('/keuangan/contract/{pengadaanId}', [RealisasiPembayaranController::class, 'index']);
        Route::post('/keuangan/payment', [RealisasiPembayaranController::class, 'storePayment']);
        Route::put('/keuangan/payment/{id}', [RealisasiPembayaranController::class, 'updatePayment']);
        Route::delete('/keuangan/payment/{id}', [RealisasiPembayaranController::class, 'destroyPayment']);
        Route::post('/keuangan/document', [RealisasiPembayaranController::class, 'uploadDocument']);
        Route::delete('/keuangan/document/{id}', [RealisasiPembayaranController::class, 'destroyDocument']);
        Route::get('/keuangan/pagu', [KeuanganPaguController::class, 'index']);
        Route::post('/keuangan/pagu', [KeuanganPaguController::class, 'store']);
        Route::delete('/keuangan/pagu/{id}', [KeuanganPaguController::class, 'destroy']);

        // Kinerja generik & target (alias /v1 — dipakai frontend Niaga)
        Route::get('/targets', [TargetTahunanController::class, 'index']);
        Route::get('/kinerja/{bidang}', [KinerjaController::class, 'index']);
        Route::post('/kinerja/{bidang}', [KinerjaController::class, 'store']);
        Route::delete('/kinerja/{bidang}', [KinerjaController::class, 'destroy']);
    });

    // ── Baca (auth:sanctum) + K3 ────────────────────────────────────────────
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/nko/summary', [NkoController::class, 'summary']);

        // K3 — kategori, target, assessment
        Route::get('/k3/categories', [K3Controller::class, 'categories']);
        Route::get('/k3/dashboard', [K3Controller::class, 'dashboard']);
        Route::get('/k3/dashboard/trend', [K3Controller::class, 'dashboardTrend']);
        Route::get('/k3/targets/{tahun}/{semester}', [K3Controller::class, 'getTargets']);
        Route::post('/k3/targets', [K3Controller::class, 'storeTarget']);
        Route::put('/k3/targets/{id}', [K3Controller::class, 'updateTarget']);
        Route::get('/k3/nko-summary/{tahun}/{semester}', [K3Controller::class, 'nkoSummary']);
        Route::get('/k3/category-summary/{code}/{tahun}/{semester}', [K3Controller::class, 'categorySummary']);
        Route::get('/k3/assessments/{tahun}/{semester}', [K3Controller::class, 'getAssessments']);
        Route::post('/k3/assessments', [K3Controller::class, 'storeAssessment']);
        Route::post('/k3/assessments/bulk', [K3Controller::class, 'storeBulkAssessment']);
        Route::post('/k3/assessments/bulk/submit', [K3Controller::class, 'submitBulkAssessment']);
        Route::post('/k3/assessments/bulk/unsubmit', [K3Controller::class, 'unsubmitBulkAssessment']);
        Route::post('/k3/assessments/bulk/approve', [K3Controller::class, 'approveBulkAssessment']);
        Route::post('/k3/assessments/bulk/revisi', [K3Controller::class, 'revisiBulkAssessment']);
        Route::post('/k3/assessments/{id}/submit', [K3Controller::class, 'submitAssessment']);
        Route::post('/k3/assessments/{id}/approve', [K3Controller::class, 'approveAssessment']);
        Route::post('/k3/assessments/{id}/revisi', [K3Controller::class, 'revisiAssessment']);

        // K3 — temuan
        Route::get('/k3/findings', [K3FindingController::class, 'index']);
        Route::post('/k3/findings', [K3FindingController::class, 'store']);
        Route::get('/k3/findings/{id}', [K3FindingController::class, 'show']);
        Route::put('/k3/findings/{id}', [K3FindingController::class, 'update']);
        Route::delete('/k3/findings/{id}', [K3FindingController::class, 'destroy']);
        Route::patch('/k3/findings/{id}/status', [K3FindingController::class, 'changeStatus']);
        Route::post('/k3/findings/{id}/progress', [K3FindingController::class, 'addProgress']);
        Route::post('/k3/findings/{id}/progress/{progressId}/attachment', [K3FindingController::class, 'addProgressAttachment']);
        Route::delete('/k3/findings/{id}/progress/{progressId}/attachment', [K3FindingController::class, 'deleteProgressAttachment']);

        // K3 — kegiatan
        Route::get('/k3/activities', [K3ActivityController::class, 'index']);
        Route::post('/k3/activities', [K3ActivityController::class, 'store']);
        Route::put('/k3/activities/{id}', [K3ActivityController::class, 'update']);
        Route::delete('/k3/activities/{id}', [K3ActivityController::class, 'destroy']);

        // Jaringan — dashboard, rating negatif, gangguan TM (baca)
        Route::get('/jaringan/dashboard', [DataJaringanController::class, 'getDashboardData']);
        Route::get('/jaringan/gangguan-list', [DataJaringanController::class, 'getGangguanList']);
        Route::get('/jaringan/rating-negatif', [RatingNegatifController::class, 'index']);
        Route::get('/jaringan/rating-negatif/rekap', [RatingNegatifController::class, 'rekap']);
        Route::get('/jaringan/rating-negatif/yoy', [RatingNegatifController::class, 'yoy']);
        Route::get('/jaringan/gangguan-tm', [GangguanTmController::class, 'index']);
        Route::get('/jaringan/gangguan-tm/lebih-5/detail', [GangguanTmController::class, 'detailLebih5Mnt']);
        Route::get('/jaringan/gangguan-tm/rekap', [GangguanTmController::class, 'rekap']);
        Route::get('/jaringan/gangguan-tm/semua-up3', [GangguanTmController::class, 'semuaUp3']);

        Route::get('/target/{bidang}/{indikator}', [TargetTahunanController::class, 'getMonthlyTarget']);
        Route::apiResource('unit-up3', UnitUp3Controller::class);
    });

    // ── Tulis Jaringan & Target (auth:sanctum + block_perencanaan) ──────────
    Route::middleware(['auth:sanctum', 'block_perencanaan'])->group(function () {
        Route::post('/jaringan/ens', [DataJaringanController::class, 'saveEns']);
        Route::delete('/jaringan/ens', [DataJaringanController::class, 'deleteEns']);
        Route::put('/jaringan/ens/{id}', [DataJaringanController::class, 'updateEns']);
        Route::delete('/jaringan/ens/{id}', [DataJaringanController::class, 'destroyEns']);
        Route::post('/jaringan/gangguan', [DataJaringanController::class, 'saveGangguan']);
        Route::post('/jaringan/gangguan-list', [DataJaringanController::class, 'saveGangguanList']);
        Route::delete('/jaringan/gangguan-list/{id}', [DataJaringanController::class, 'deleteGangguanList']);

        Route::post('/jaringan/rating-negatif', [RatingNegatifController::class, 'store']);
        Route::delete('/jaringan/rating-negatif/{id}', [RatingNegatifController::class, 'destroy']);

        Route::post('/jaringan/gangguan-tm', [GangguanTmController::class, 'store']); // legacy
        Route::post('/jaringan/gangguan-tm/kurang-5', [GangguanTmController::class, 'storeKurang5Mnt']);
        Route::put('/jaringan/gangguan-tm/kurang-5/{id}', [GangguanTmController::class, 'updateKurang5Mnt']);
        Route::delete('/jaringan/gangguan-tm/kurang-5/{id}', [GangguanTmController::class, 'deleteKurang5Mnt']);
        Route::post('/jaringan/gangguan-tm/lebih-5', [GangguanTmController::class, 'storeLebih5Mnt']);
        Route::put('/jaringan/gangguan-tm/lebih-5/{tahun}/{bulan}', [GangguanTmController::class, 'updateLebih5Mnt']);
        Route::post('/jaringan/gangguan-tm/detail-lebih5', [GangguanTmController::class, 'insertDetailLebih5Mnt']);
        Route::put('/jaringan/gangguan-tm/detail-lebih5/{id}', [GangguanTmController::class, 'updateDetailLebih5Mnt']);
        Route::delete('/jaringan/gangguan-tm/detail-lebih5/{id}', [GangguanTmController::class, 'deleteDetailLebih5Mnt']);

        Route::post('/targets', [TargetTahunanController::class, 'store']);
        Route::put('/target/{bidang}/{indikator}/{tahun}', [TargetTahunanController::class, 'updateMonthlyTarget']);
        Route::put('/target/reset-auto/{bidang}/{indikator}/{tahun}', [TargetTahunanController::class, 'resetToAuto']);

        Route::get('/target-ganti-meter-harian', [TargetGantiMeterHarianController::class, 'index']);
        Route::post('/target-ganti-meter-harian/bulk', [TargetGantiMeterHarianController::class, 'storeBulk']);
    });
});
