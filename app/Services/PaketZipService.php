<?php

namespace App\Services;

use App\Models\Laporan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class PaketZipService
{
    public function __construct(
        private readonly LaporanGeneratorService $generator,
        private readonly SppdService $sppdService,
        private readonly HotelInvoiceService $invoiceService
    ) {}
    /**
     * Bangun file ZIP berisi 1 folder gabungan (Laporan, SPPD, Invoice Hotel) untuk 1 perjalanan dinas.
     */
    public function buildSingleTripZip(Laporan $laporan): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia.');
        }

        $folderName = $this->makeFolderName($laporan);
        $zipPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . 'paket_spj_' . uniqid('', true) . '.zip';

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat arsip ZIP sementara.');
        }

        try {
            $zip->addEmptyDir($folderName);
            $zip->addFromString($folderName . '/01_Laporan-Perjalanan-Dinas.pdf', $this->renderLaporanPdfBytes($laporan));
            $zip->addFromString($folderName . '/02_SPPD.pdf', $this->renderSppdPdfBytes($laporan));
            $zip->addFromString($folderName . '/03_Invoice-Hotel.pdf', $this->renderInvoicePdfBytes($laporan));
        } catch (\Throwable $e) {
            $zip->close();
            if (is_file($zipPath)) {
                @unlink($zipPath);
            }
            throw $e;
        }

        $zip->close();

        return [
            'path'          => $zipPath,
            'download_name' => $folderName . '.zip',
        ];
    }
    /**
     * Bangun file ZIP induk berisi 1 folder rapi per perjalanan dinas.
     */
    public function buildAllTripsZip(iterable $laporanList): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia.');
        }

        @set_time_limit(300);

        $zipPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . 'paket_semua_spj_' . uniqid('', true) . '.zip';

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat arsip ZIP sementara.');
        }

        $usedFolders = [];
        $seq = 1;

        try {
            foreach ($laporanList as $laporan) {
                $baseFolder = $this->makeFolderName($laporan, $seq);
                $folderName = $baseFolder;
                $suffix = 2;
                while (isset($usedFolders[$folderName])) {
                    $folderName = $baseFolder . '_' . $suffix;
                    $suffix++;
                }
                $usedFolders[$folderName] = true;

                $zip->addEmptyDir($folderName);
                $zip->addFromString($folderName . '/01_Laporan-Perjalanan-Dinas.pdf', $this->renderLaporanPdfBytes($laporan));
                $zip->addFromString($folderName . '/02_SPPD.pdf', $this->renderSppdPdfBytes($laporan));
                $zip->addFromString($folderName . '/03_Invoice-Hotel.pdf', $this->renderInvoicePdfBytes($laporan));
                $seq++;
            }
        } catch (\Throwable $e) {
            $zip->close();
            if (is_file($zipPath)) {
                @unlink($zipPath);
            }
            throw $e;
        }

        $zip->close();

        return [
            'path'          => $zipPath,
            'download_name' => 'Paket-SPJ-DLIP-' . date('Ymd-His') . '.zip',
        ];
    }

    private function renderLaporanPdfBytes(Laporan $laporan): string
    {
        $data = $laporan->toArray();
        $data['_id'] = (string) $laporan->_id;

        $report = $data['generated_report'] ?? null;
        if (!is_array($report) || empty($report['meta']) || empty($report['bab1_pendahuluan'])) {
            $report = $this->generator->generate($data, false);
        }

        $logoPath = file_exists(public_path('images/logo-dlip.jpg'))
            ? public_path('images/logo-dlip.jpg')
            : public_path('images/logo-kementan.svg');
        $logoMime = str_ends_with($logoPath, '.svg') ? 'image/svg+xml' : 'image/jpeg';
        $logoDataUri = $this->fileToDataUri($logoPath, $logoMime);
        $dokumentasiPdf = $this->resolveDokumentasiDataUris(is_array($data['dokumentasi'] ?? null) ? $data['dokumentasi'] : []);

        return Pdf::loadView('laporan.pdf', [
            'data'           => $data,
            'report'         => $report,
            'logoDataUri'    => $logoDataUri,
            'dokumentasiPdf' => $dokumentasiPdf,
        ])
        ->setPaper('a4', 'portrait')
        ->setOption([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled'      => false,
            'defaultFont'          => 'Times-Roman',
        ])
        ->output();
    }

    private function renderSppdPdfBytes(Laporan $laporan): string
    {
        $sppd = $this->sppdService->build($laporan);

        return Pdf::loadView('sppd.pdf', [
            'sppd' => $sppd,
        ])
        ->setPaper('a4', 'portrait')
        ->setOption([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled'      => false,
            'defaultFont'          => 'Helvetica',
        ])
        ->output();
    }

    private function renderInvoicePdfBytes(Laporan $laporan): string
    {
        $invoice = $this->invoiceService->build($laporan, false, true);

        $defaultFont = ($invoice['hotel_kode'] ?? '') === 'novotel_karawang'
            ? 'Courier'
            : (in_array($invoice['hotel_kode'] ?? '', ['alhambra_tasikmalaya', 'diara_cileungsi', 'grand_dian_slawi'], true) ? 'Times-Roman' : 'Helvetica');

        return Pdf::loadView('invoice.pdf', [
            'invoice' => $invoice,
        ])
        ->setPaper('a4', 'portrait')
        ->setOption([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled'      => false,
            'defaultFont'          => $defaultFont,
        ])
        ->output();
    }

    private function makeFolderName(Laporan $laporan, ?int $seq = null): string
    {
        $tujuan = Str::slug((string) ($laporan->tempat_tujuan ?: 'lokasi-dinas'), '-');
        $tglRaw = trim((string) ($laporan->tanggal_mulai ?: ''));
        $tglSlug = $tglRaw !== '' ? Str::slug($tglRaw, '-') : '';
        $namaArr = is_array($laporan->nama) ? array_values(array_filter($laporan->nama)) : [];
        $firstNama = !empty($namaArr) ? Str::slug((string) $namaArr[0], '-') : 'pelaksana';

        $parts = array_filter([
            $seq !== null ? str_pad((string) $seq, 2, '0', STR_PAD_LEFT) : null,
            $tujuan ?: 'perjalanan',
            $tglSlug ?: null,
            $firstNama ?: null,
        ]);

        $raw = implode('_', $parts);
        return Str::limit($raw ?: 'paket-spj-dlip', 75, '');
    }

    private function resolveDokumentasiDataUris(array $files): array
    {
        $result = [];
        foreach ($files as $file) {
            if (!$file) {
                continue;
            }
            $publicPath = storage_path('app/public/dokumentasi/' . $file);
            $legacyPath = storage_path('app/private/public/dokumentasi/' . $file);
            $actualPath = file_exists($publicPath) ? $publicPath : (file_exists($legacyPath) ? $legacyPath : null);

            if ($actualPath) {
                $mime = mime_content_type($actualPath) ?: 'image/jpeg';
                $uri = $this->fileToDataUri($actualPath, $mime);
                if ($uri) {
                    $result[] = [
                        'name'     => $file,
                        'data_uri' => $uri,
                    ];
                }
            }
        }
        return $result;
    }

    private function fileToDataUri(string $path, string $mime): ?string
    {
        if (!file_exists($path)) {
            return null;
        }
        $bytes = @file_get_contents($path);
        if ($bytes === false) {
            return null;
        }
        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }
}
