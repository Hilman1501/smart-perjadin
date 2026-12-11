<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Services\HotelInvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class InvoiceHotelController extends Controller
{
    public function __construct(
        private readonly HotelInvoiceService $invoiceService
    ) {}

    // ================= DAFTAR INVOICE HOTEL (TERHUBUNG 1:1 DENGAN LAPORAN & SPPD) =================
    public function index(Request $request)
    {
        $hotelCatalog = HotelInvoiceService::hotelCatalog();
        $q = trim((string) $request->query('q', ''));

        $laporanList = Laporan::select([
            '_id', 'nomor_spd', 'nama', 'tempat_tujuan', 'tanggal_mulai', 'tanggal_selesai',
            'maksud_tujuan', 'status', 'hotel_kode', 'harga_kamar', 'invoice_data', 'created_at',
        ])->orderBy('created_at', 'desc')->get();
        if ($q !== '') {
            $qLower = mb_strtolower($q, 'UTF-8');
            $laporanList = $laporanList->filter(function ($item) use ($qLower) {
                $haystack = implode(' ', [
                    is_array($item->nama) ? implode(' ', $item->nama) : (string) $item->nama,
                    (string) ($item->tempat_tujuan ?? ''),
                    (string) ($item->maksud_tujuan ?? ''),
                    (string) ($item->hotel_kode ?? ''),
                ]);
                return str_contains(mb_strtolower($haystack, 'UTF-8'), $qLower);
            })->values();
        }

        $invoiceRows = $laporanList->map(function ($laporan) {
            return [
                'laporan' => $laporan,
                'invoice' => $this->invoiceService->build($laporan, false, false),
            ];
        });

        return view('invoice.index', [
            'invoiceRows'  => $invoiceRows,
            'hotelCatalog' => $hotelCatalog,
            'searchQuery'  => $q,
        ]);
    }

    // ================= PRATINJAU KERTAS INVOICE HOTEL =================
    public function show($id)
    {
        $laporan = $this->findLaporanSafely($id);
        if (!$laporan) {
            return redirect()->route('invoice.index')
                ->with('error', 'Data perjalanan dinas tidak ditemukan.');
        }

        $hotelCatalog = HotelInvoiceService::hotelCatalog();
        $invoice = $this->invoiceService->build($laporan, false, false);

        return view('invoice.show', [
            'laporan'      => $laporan,
            'invoice'      => $invoice,
            'hotelCatalog' => $hotelCatalog,
        ]);
    }

    // ================= GANTI HOTEL / HARGA KAMAR / ACAK ULANG CEPAT =================
    public function quickUpdate(Request $request, $id)
    {
        $laporan = $this->findLaporanSafely($id);
        if (!$laporan) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Data tidak ditemukan'], 404);
            }
            return redirect()->route('invoice.index')->with('error', 'Data tidak ditemukan.');
        }

        $catalog = HotelInvoiceService::hotelCatalog();
        $hotelChanged = false;

        if ($request->has('hotel_kode')) {
            $newHotel = trim((string) $request->input('hotel_kode', ''));
            if ($newHotel === '' || $newHotel === 'auto') {
                $resolved = HotelInvoiceService::resolveHotelKode('auto', $laporan->tempat_tujuan ?? '', (string) $laporan->_id);
                $hotelChanged = ($laporan->hotel_kode !== $resolved);
                $laporan->hotel_kode = $resolved;
            } elseif (isset($catalog[$newHotel])) {
                $hotelChanged = ($laporan->hotel_kode !== $newHotel);
                $laporan->hotel_kode = $newHotel;
            }
        }

        if ($request->has('person_rates') && is_array($request->input('person_rates'))) {
            $laporan->harga_kamar = HotelInvoiceService::formatInputRate($request->input('person_rates'));
            $resetOverrides = true;
        } elseif ($request->has('harga_kamar')) {
            $rawHarga = trim((string) $request->input('harga_kamar', ''));
            $laporan->harga_kamar = HotelInvoiceService::formatInputRate($rawHarga);
            $resetOverrides = true;
        } else {
            $resetOverrides = false;
        }

        if ($resetOverrides) {
            // Reset rate_overridden & room_type_overridden agar tarif dan tipe kamar selalu sinkron
            $invData = is_array($laporan->invoice_data) ? $laporan->invoice_data : [];
            if (!empty($invData['folios']) && is_array($invData['folios'])) {
                foreach ($invData['folios'] as &$f) {
                    unset($f['rate_overridden'], $f['room_type_overridden']);
                    if (!empty($f['guest_rows']) && is_array($f['guest_rows'])) {
                        foreach ($f['guest_rows'] as &$gr) {
                            unset($gr['rate_overridden']);
                        }
                        unset($gr);
                    }
                }
                unset($f);
                $laporan->invoice_data = $invData;
            }
        }

        if ($request->filled('room_mode')) {
            $mode = (string) $request->input('room_mode');
            if (in_array($mode, ['auto', 'per_orang', 'twin'], true)) {
                $invData = is_array($laporan->invoice_data) ? $laporan->invoice_data : [];
                $invData['room_mode'] = $mode;
                $laporan->invoice_data = $invData;
            }
        }

        $laporan->save();

        $forceRegenerate = $hotelChanged || (bool) $request->boolean('randomize');
        $invoice = $this->invoiceService->build($laporan, $forceRegenerate, false);

        if ($request->expectsJson()) {
            return response()->json([
                'ok'            => true,
                'hotel_kode'    => $invoice['hotel_kode'],
                'hotel_nama'    => $invoice['hotel']['nama'],
                'harga_display' => $invoice['harga_display'],
                'invoice_url'   => route('invoice.show', ['id' => (string) $laporan->_id]),
                'pdf_url'       => route('invoice.pdf', ['id' => (string) $laporan->_id]),
            ]);
        }

        $msg = $request->boolean('randomize')
            ? 'Nomor invoice dan nomor kamar berhasil diacak ulang secara unik.'
            : 'Pengaturan hotel (' . $invoice['hotel']['nama'] . ') & harga kamar berhasil diperbarui.';

        return redirect()
            ->route('invoice.show', ['id' => (string) $laporan->_id])
            ->with('success', $msg);
    }

    // ================= SIMPAN DETAIL LENGKAP INVOICE (MODAL EDIT) =================
    public function update(Request $request, $id)
    {
        $laporan = $this->findLaporanSafely($id);
        if (!$laporan) {
            return redirect()->route('invoice.index')->with('error', 'Data tidak ditemukan.');
        }

        $catalog = HotelInvoiceService::hotelCatalog();
        $hotelKode = trim((string) $request->input('hotel_kode', $laporan->hotel_kode ?? ''));
        if (!isset($catalog[$hotelKode])) {
            $hotelKode = HotelInvoiceService::resolveHotelKode('auto', $laporan->tempat_tujuan ?? '', (string) $laporan->_id);
        }

        $prevHotel = $laporan->hotel_kode;
        $laporan->hotel_kode = $hotelKode;

        if ($request->has('harga_kamar')) {
            $laporan->harga_kamar = HotelInvoiceService::formatInputRate($request->input('harga_kamar', ''));
        }

        $saved = is_array($laporan->invoice_data) ? $laporan->invoice_data : [];
        $roomMode = in_array($request->input('room_mode'), ['auto', 'per_orang', 'twin'], true)
            ? (string) $request->input('room_mode')
            : ($saved['room_mode'] ?? 'auto');

        $saved['custom_arrival'] = trim((string) $request->input('custom_arrival', ''));
        $saved['custom_departure'] = trim((string) $request->input('custom_departure', ''));
        $saved['room_mode'] = $roomMode;

        // Jika hotel diganti dari dalam modal dan user tidak mengedit folio hotel yang sama, regenerate sesuai format hotel baru
        if ($prevHotel !== $hotelKode) {
            $laporan->invoice_data = $saved;
            $laporan->save();
            $this->invoiceService->build($laporan, true, false);

            return redirect()
                ->route('invoice.show', ['id' => (string) $laporan->_id])
                ->with('success', 'Template hotel diubah ke ' . $catalog[$hotelKode]['nama'] . ' dengan nomor invoice baru.');
        }

        $foliosInput = $request->input('folios', []);
        $collectedRates = [];
        if (is_array($foliosInput) && !empty($saved['folios'])) {
            foreach ($saved['folios'] as $idx => &$folio) {
                if (!isset($foliosInput[$idx]) || !is_array($foliosInput[$idx])) {
                    continue;
                }
                $in = $foliosInput[$idx];

                if (isset($in['guest_name'])) {
                    $folio['guest_name'] = trim((string) $in['guest_name']);
                }
                if (isset($in['secondary_guest'])) {
                    $folio['secondary_guest'] = trim((string) $in['secondary_guest']);
                }
                if (isset($in['title']) && in_array($in['title'], ['Mr', 'Mrs', 'Ms'], true)) {
                    $folio['title'] = $in['title'];
                }
                if (isset($in['secondary_title']) && in_array($in['secondary_title'], ['Mr', 'Mrs', 'Ms'], true)) {
                    $folio['secondary_title'] = $in['secondary_title'];
                }
                if (isset($in['room_no'])) {
                    $folio['room_no'] = trim((string) $in['room_no']);
                }
                if (isset($in['invoice_no']) && trim((string) $in['invoice_no']) !== '') {
                    $folio['invoice_no'] = trim((string) $in['invoice_no']);
                }
                if (isset($in['folio_no']) && trim((string) $in['folio_no']) !== '') {
                    $folio['folio_no'] = trim((string) $in['folio_no']);
                }
                if (isset($in['res_code'])) {
                    $folio['res_code'] = trim((string) $in['res_code']);
                }
                if (isset($in['cashier'])) {
                    $folio['cashier'] = trim((string) $in['cashier']);
                }
                if (isset($in['rate']) && trim((string) $in['rate']) !== '') {
                    $parsedRate = HotelInvoiceService::parseRoomRates($in['rate'], (int) ($folio['rate'] ?? 650000))[0];
                    $folio['rate'] = $parsedRate;
                    $folio['rate_overridden'] = true;
                    $collectedRates[] = $parsedRate;
                }
                if (isset($in['room_type'])) {
                    $submittedType = trim((string) $in['room_type']);
                    $autoType = HotelInvoiceService::resolveRoomTypeByRate($hotelKode, (int) ($folio['rate'] ?? 650000));
                    if ($submittedType !== '' && $submittedType !== $autoType) {
                        $folio['room_type'] = $submittedType;
                        $folio['room_type_overridden'] = true;
                    } else {
                        $folio['room_type'] = $autoType;
                        unset($folio['room_type_overridden']);
                    }
                }

                // Baris multi-tamu untuk The Alana Sentul
                if (!empty($in['guest_rows']) && is_array($in['guest_rows'])) {
                    $cleanRows = [];
                    $collectedRates = [];
                    foreach ($in['guest_rows'] as $gIdx => $gr) {
                        $gRate = HotelInvoiceService::parseRoomRates($gr['rate'] ?? '', (int) ($folio['rate'] ?? 918000))[0];
                        $cleanRows[] = [
                            'guest_name'      => trim((string) ($gr['guest_name'] ?? 'Guest')),
                            'room_no'         => trim((string) ($gr['room_no'] ?? '-')) ?: '-',
                            'rate'            => $gRate,
                            'rate_overridden' => true,
                        ];
                        $collectedRates[] = $gRate;
                    }
                    $folio['guest_rows'] = $cleanRows;
                }
            }
            unset($folio);
        }

        if (!empty($collectedRates)) {
            $laporan->harga_kamar = HotelInvoiceService::formatInputRate($collectedRates);
        }

        $laporan->invoice_data = $saved;
        $laporan->save();

        return redirect()
            ->route('invoice.show', ['id' => (string) $laporan->_id])
            ->with('success', 'Detail Invoice Hotel berhasil disimpan.');
    }

    // ================= UNDUH PDF INVOICE HOTEL A4 =================
    public function pdf(Request $request, $id)
    {
        $laporan = $this->findLaporanSafely($id);
        if (!$laporan) {
            return redirect()->route('invoice.index')->with('error', 'Data Invoice tidak ditemukan.');
        }

        $invoice = $this->invoiceService->build($laporan, false, true);

        // Opsional: cetak hanya 1 folio tertentu jika parameter ?folio=index dikirim
        $onlyFolio = $request->query('folio');
        if ($onlyFolio !== null && $onlyFolio !== '' && is_numeric($onlyFolio)) {
            $filtered = array_values(array_filter(
                $invoice['folios'],
                fn ($f) => (int) $f['index'] === (int) $onlyFolio
            ));
            if (!empty($filtered)) {
                $invoice['folios'] = $filtered;
            }
        }

        $hotelSlug = Str::slug($invoice['hotel']['nama'] ?? 'Hotel');
        $guestSlug = Str::slug($invoice['folios'][0]['guest_name'] ?? 'Pelaksana');
        $fileName = 'Invoice-' . $hotelSlug . '-' . $guestSlug . '.pdf';

        $defaultFont = $invoice['hotel_kode'] === 'novotel_karawang'
            ? 'Courier'
            : (in_array($invoice['hotel_kode'], ['alhambra_tasikmalaya', 'diara_cileungsi', 'grand_dian_slawi'], true) ? 'Times-Roman' : 'Helvetica');

        $pdf = Pdf::loadView('invoice.pdf', [
            'invoice' => $invoice,
        ])
        ->setPaper('a4', 'portrait')
        ->setOption([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled'      => false,
            'defaultFont'          => $defaultFont,
        ]);

        return $pdf->download($fileName);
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
