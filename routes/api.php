<?php

use Illuminate\Support\Facades\Route;

// ============== AUTH ==============
use App\Http\Controllers\AuthController;
Route::post('/login',  [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::get('/me',      [AuthController::class, 'me'])->middleware('auth:sanctum');

// ============== PUBLIK (tanpa auth) ==============
use App\Http\Controllers\Public\JembatanPublicController;
use App\Http\Controllers\Public\GaleriPublicController;
use App\Http\Controllers\Public\ProfilPublicController;

Route::get('/public/jembatan', [JembatanPublicController::class, 'featureCollection']);
Route::get('/public/galeri',   [GaleriPublicController::class,   'index']);
Route::get('/public/profil',   [ProfilPublicController::class,   'show']);

// ============== PEGAWAI (viewer) ==============
use App\Http\Controllers\Pegawai\DashboardPegawaiController;
use App\Http\Controllers\Pegawai\JembatanViewerController;
use App\Http\Controllers\Pegawai\LaporanPegawaiController;

Route::middleware(['auth:sanctum', 'role:pegawai,operator,admin'])->group(function () {
    Route::get('/viewer/dashboard', [DashboardPegawaiController::class, 'stats']);
    Route::get('/viewer/jembatan',  [JembatanViewerController::class,  'index']);
    Route::get('/viewer/jembatan/{id}', [JembatanViewerController::class, 'show']);
    Route::get('/viewer/laporan/monitoring', [LaporanPegawaiController::class, 'monitoring']);
});

// ============== OPERATOR (CRUD + export) ==============
use App\Http\Controllers\Operator\DashboardOperatorController;
use App\Http\Controllers\Operator\JembatanOperatorController;
use App\Http\Controllers\Operator\MonitoringOperatorController;
use App\Http\Controllers\Operator\ExportOperatorController;
// VALIDASI & DOKUMEN
use App\Http\Controllers\Operator\GeometryValidationController;
use App\Http\Controllers\Operator\DokumenOperatorController;


Route::middleware(['auth:sanctum', 'role:operator,admin'])->group(function () {
    // --- Dashboard (sudah ada)
    Route::get('/operator/dashboard', [DashboardOperatorController::class, 'stats']);

    // --- Jembatan CRUD (sudah ada)
    Route::post('/operator/jembatan',                  [JembatanOperatorController::class, 'store']);
    Route::put('/operator/jembatan/{id}',              [JembatanOperatorController::class, 'update']);
    Route::delete('/operator/jembatan/{id}',           [JembatanOperatorController::class, 'destroy']);
    Route::post('/operator/jembatan/{id}/geom-wkt',    [JembatanOperatorController::class, 'setGeomWkt']);
    Route::post('/operator/jembatan/{id}/geom-coords', [JembatanOperatorController::class, 'setGeomCoords']);

    // --- VALIDASI GEOMETRI (baru → node “Valid / Tidak valid”)
    Route::post('/operator/validate/linestring', [GeometryValidationController::class, 'validateLine']);

    // --- MONITORING CRUD (sudah ada)
    Route::post('/operator/monitoring',        [MonitoringOperatorController::class, 'store']);
    Route::put('/operator/monitoring/{id}',    [MonitoringOperatorController::class, 'update']);
    Route::delete('/operator/monitoring/{id}', [MonitoringOperatorController::class, 'destroy']);

    // --- DOKUMEN/FOTO (baru → node “Unggah Dokumen/Foto”)
    Route::get('/operator/jembatan/{id}/dokumen',  [DokumenOperatorController::class, 'index']);
    Route::post('/operator/jembatan/{id}/dokumen', [DokumenOperatorController::class, 'store']);   // multipart/form-data
    Route::delete('/operator/dokumen/{id}',        [DokumenOperatorController::class, 'destroy']);

    // --- EXPORT (tambahan preset + status + download)
    Route::post('/operator/export',            [ExportOperatorController::class, 'queue']);   // sudah ada
    Route::get('/operator/export/presets',     [ExportOperatorController::class, 'presets']); // checklist & filter keys
    Route::get('/operator/export/jobs',        [ExportOperatorController::class, 'myJobs']);  // daftar job user
    Route::get('/operator/export/jobs/{id}/file', [ExportOperatorController::class, 'download']); // unduh hasil (status=done)

    // --- (opsional) data GeoJSON utk layer editor operator (re-use viewer)
    Route::get('/operator/jembatan',      [JembatanViewerController::class, 'index']);
    Route::get('/operator/jembatan/{id}', [JembatanViewerController::class, 'show']);
});

// ============== ADMIN (manajemen & konfigurasi) ==============
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\Admin\WilayahAdminController;
use App\Http\Controllers\Admin\ReferenceAdminController;
use App\Http\Controllers\Admin\AuditAdminController;
use App\Http\Controllers\Admin\ExportPolicyAdminController;
use App\Http\Controllers\Admin\ExportChecklistAdminController;


Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('/admin/dashboard', [\App\Http\Controllers\Admin\DashboardAdminController::class, 'stats']);

    // Users
    Route::get('/admin/users',         [UserAdminController::class, 'index']);
    Route::post('/admin/users',        [UserAdminController::class, 'store']);
    Route::put('/admin/users/{id}',    [UserAdminController::class, 'update']);
    Route::delete('/admin/users/{id}', [UserAdminController::class, 'destroy']);
    Route::post('/admin/users/{id}/roles', [UserAdminController::class, 'syncRoles']);

    Route::get('/admin/export/checklist',  [ExportChecklistAdminController::class, 'get']);
    Route::post('/admin/export/checklist', [ExportChecklistAdminController::class, 'set']);

    // Wilayah (kecamatan & kelurahan)
    Route::get('/admin/wilayah/kecamatan',          [WilayahAdminController::class, 'listKecamatan']);
    Route::post('/admin/wilayah/kecamatan',         [WilayahAdminController::class, 'storeKecamatan']);
    Route::post('/admin/wilayah/kecamatan/{id}/geom-wkt', [WilayahAdminController::class, 'setGeomKecamatanWkt']);

    Route::get('/admin/wilayah/kelurahan',          [WilayahAdminController::class, 'listKelurahan']);
    Route::post('/admin/wilayah/kelurahan',         [WilayahAdminController::class, 'storeKelurahan']);
    Route::post('/admin/wilayah/kelurahan/{id}/geom-wkt', [WilayahAdminController::class, 'setGeomKelurahanWkt']);

    // Referensi + Export policy + Audit
    Route::get('/admin/ref',           [ReferenceAdminController::class, 'all']);
    Route::post('/admin/ref',        [ReferenceAdminController::class, 'update']); // simpan tipe/kondisi dsb
    Route::get('/admin/export/policy', [ExportPolicyAdminController::class, 'getPolicy']);
    Route::post('/admin/export/policy',[ExportPolicyAdminController::class, 'setPolicy']);
    Route::get('/admin/audit',         [AuditAdminController::class, 'index']);
});
