<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Services\PaketZipService;

class PaketZipController extends Controller
{
    public function __construct(
        private readonly PaketZipService $paketZip
    ) {}

    /**
     * Unduh 1 folder ZIP berisi gabungan Laporan, SPPD, dan Invoice Hotel untuk 1 perjalanan dinas.
     */
    public function downloadOne($id)
    {
        $laporan = $this->findLaporanSafely($id);
        if (!$laporan) {
            return redirect()->back()->with('error', 'Data perjalanan dinas tidak ditemukan.');
        }

        $zip = $this->paketZip->buildSingleTripZip($laporan);

        return response()
            ->download($zip['path'], $zip['download_name'], [
                'Content-Type' => 'application/zip',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Unduh 1 file ZIP induk berisi 1 folder per perjalanan dinas (Laporan, SPPD, Invoice Hotel).
     */
    public function downloadAll()
    {
        $list = Laporan::orderBy('created_at', 'desc')->get();
        if ($list->isEmpty()) {
            return redirect()->back()->with('error', 'Belum ada data perjalanan dinas untuk diunduh.');
        }

        $zip = $this->paketZip->buildAllTripsZip($list);

        return response()
            ->download($zip['path'], $zip['download_name'], [
                'Content-Type' => 'application/zip',
            ])
            ->deleteFileAfterSend(true);
    }

    private function findLaporanSafely($id): ?Laporan
    {
        if (!$id) {
            return null;
        }
        try {
            return Laporan::find($id);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
