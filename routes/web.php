<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InvoiceHotelController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LokasiPejabatController;
use App\Http\Controllers\PaketZipController;
use App\Http\Controllers\PelaksanaController;
use App\Http\Controllers\SppdController;

Route::get('/', [LaporanController::class, 'dashboard'])->name('dashboard');

Route::get('/panduan/download', function () {
    $file = base_path('Panduan_Penggunaan_Laporan_Dinas_DLIP.docx');
    abort_unless(is_file($file), 404, 'File panduan belum tersedia.');

    return response()->download(
        $file,
        'Panduan_Penggunaan_Laporan_Dinas_DLIP.docx',
        ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
    );
})->name('panduan.download');

Route::get('/form', [LaporanController::class, 'index'])->name('form');
Route::post('/form', [LaporanController::class, 'store'])->name('form.store');

Route::get('/table', [LaporanController::class, 'table'])->name('table');

Route::prefix('laporan')->name('laporan.')->group(function () {
    Route::get('/', [LaporanController::class, 'laporanIndex'])->name('index');
    Route::post('/autosave', [LaporanController::class, 'autosave'])->name('autosave');
    Route::post('/autosave-file', [LaporanController::class, 'autosaveFile'])->name('autosaveFile');
    Route::post('/batch-generate', [LaporanController::class, 'batchGenerate'])->name('batchGenerate');
    Route::post('/import/preview', [\App\Http\Controllers\ExcelImportController::class, 'preview'])->name('import.preview');
    Route::post('/import/commit', [\App\Http\Controllers\ExcelImportController::class, 'commit'])->name('import.commit');

    Route::get('/kertas/{id?}', [LaporanController::class, 'kertas'])->name('kertas');
    Route::get('/kertas/{id?}/pdf', [LaporanController::class, 'pdf'])->name('kertas.pdf');

    Route::post('/{id}/regenerate', [LaporanController::class, 'regenerate'])->name('regenerate');
    Route::post('/{id}/template', [LaporanController::class, 'updateTemplate'])->name('updateTemplate');
    Route::post('/{id}/narasi', [LaporanController::class, 'updateNarasi'])->name('updateNarasi');
    Route::post('/{id}/unlock', [LaporanController::class, 'unlock'])->name('unlock');
    Route::delete('/all', [LaporanController::class, 'destroyAll'])->name('destroyAll');
    Route::delete('/{id}/file', [LaporanController::class, 'deleteFile'])->name('deleteFile');
    Route::delete('/{id}', [LaporanController::class, 'destroy'])->name('destroy');
});

Route::prefix('paket')->name('paket.')->group(function () {
    Route::get('/zip/all', [PaketZipController::class, 'downloadAll'])->name('zip.all');
    Route::get('/zip/{id}', [PaketZipController::class, 'downloadOne'])->name('zip.one');
});

Route::prefix('sppd')->name('sppd.')->group(function () {
    Route::get('/', [SppdController::class, 'index'])->name('index');
    Route::post('/ppk', [SppdController::class, 'storePpk'])->name('ppk.store');
    Route::get('/{id}', [SppdController::class, 'show'])->name('show');
    Route::post('/{id}/ppk', [SppdController::class, 'updatePpk'])->name('updatePpk');
    Route::post('/{id}', [SppdController::class, 'update'])->name('update');
    Route::get('/{id}/pdf', [SppdController::class, 'pdf'])->name('pdf');
});

Route::prefix('invoice-hotel')->name('invoice.')->group(function () {
    Route::get('/', [InvoiceHotelController::class, 'index'])->name('index');
    Route::get('/{id}', [InvoiceHotelController::class, 'show'])->name('show');
    Route::post('/{id}/quick', [InvoiceHotelController::class, 'quickUpdate'])->name('quickUpdate');
    Route::post('/{id}', [InvoiceHotelController::class, 'update'])->name('update');
    Route::get('/{id}/pdf', [InvoiceHotelController::class, 'pdf'])->name('pdf');
});

Route::prefix('pelaksana')->name('pelaksana.')->group(function () {
    Route::get('/', [PelaksanaController::class, 'index'])->name('index');
    Route::post('/', [PelaksanaController::class, 'store'])->name('store');
    Route::put('/{id}', [PelaksanaController::class, 'update'])->name('update');
    Route::delete('/{id}', [PelaksanaController::class, 'destroy'])->name('destroy');
});

Route::prefix('lokasi-pejabat')->name('lokasi.')->group(function () {
    Route::get('/', [LokasiPejabatController::class, 'index'])->name('index');
    Route::post('/', [LokasiPejabatController::class, 'store'])->name('store');
    Route::put('/{id}', [LokasiPejabatController::class, 'update'])->name('update');
    Route::delete('/{id}', [LokasiPejabatController::class, 'destroy'])->name('destroy');
});
