@extends('layouts.partials.main')

@section('title', 'Pratinjau Laporan')
@section('page_heading', 'Pratinjau Laporan Perjalanan Dinas')

@section('content')
@php
    $meta          = $report['meta'] ?? [];
    $bab1          = $report['bab1_pendahuluan'] ?? [];
    $bab2          = $report['bab2_maksud_tujuan'] ?? ['uraian' => '', 'poin' => []];
    $bab3          = $report['bab3_pelaksanaan'] ?? ['ringkasan' => '', 'pihak_terkait' => []];
    $bab4          = $report['bab4_hasil_kegiatan'] ?? ['uraian' => [], 'poin_capaian' => []];
    $bab5          = $report['bab5_evaluasi'] ?? ['narasi' => '', 'kendala' => [], 'upaya_penanganan' => []];
    $bab6          = $report['bab6_kesimpulan_saran'] ?? ['kesimpulan' => '', 'rekomendasi' => []];
    $penutup       = $report['penutup'] ?? '';
    $pelaksana     = $meta['pelaksana'] ?? ($data['nama'] ?? []);
    $docId         = $data['_id'] ?? null;
    $unitKerja     = $meta['unit_kerja'] ?? 'Direktorat Jenderal Lahan dan Irigasi Pertanian';

    $tplList       = $reportTemplates ?? \App\Services\LaporanGeneratorService::reportTemplates();
    $templateKode  = $meta['template_laporan'] ?? ($data['template_laporan'] ?? 'klasik_resmi');
    if (!isset($tplList[$templateKode])) {
        $templateKode = 'klasik_resmi';
    }

    $depthList     = $narrativeDepths ?? \App\Services\LaporanGeneratorService::narrativeDepths();
    $currentDepth  = $meta['gaya_panjang'] ?? ($data['gaya_panjang'] ?? 'standar');
    if (!isset($depthList[$currentDepth])) {
        $currentDepth = 'standar';
    }

    // Normalisasi paragraf fleksibel: mendukung teks string (multi-baris) maupun array
    $toParagraphs = function ($val): array {
        if (is_array($val)) {
            $out = [];
            foreach ($val as $item) {
                $parts = preg_split('/\r?\n\s*\r?\n|\r?\n/', (string) $item) ?: [];
                foreach ($parts as $p) {
                    $p = trim($p);
                    if ($p !== '') {
                        $out[] = $p;
                    }
                }
            }
            return $out;
        }
        $parts = preg_split('/\r?\n\s*\r?\n|\r?\n/', (string) $val) ?: [];
        return array_values(array_filter(array_map('trim', $parts), fn ($v) => $v !== ''));
    };

    $bab1Paras    = $toParagraphs($bab1);
    $bab2Paras    = $toParagraphs($bab2['uraian'] ?? '');
    $bab3Paras    = $toParagraphs($bab3['ringkasan'] ?? '');
    $bab4Paras    = $toParagraphs($bab4['uraian'] ?? []);
    $bab5Paras    = $toParagraphs($bab5['narasi'] ?? '');
    $bab6Paras    = $toParagraphs($bab6['kesimpulan'] ?? '');
    $penutupParas = $toParagraphs($penutup);

    $secNumbers = match ($templateKode) {
        'bingkai_ganda'  => ['BAB I.', 'BAB II.', 'BAB III.', 'BAB IV.', 'BAB V.', 'BAB VI.', 'BAB VII.', 'BAB VIII.'],
        'ringkas_naskah' => ['A.', 'B.', 'C.', 'D.', 'E.', 'F.', 'G.', 'H.'],
        default          => ['I.', 'II.', 'III.', 'IV.', 'V.', 'VI.', 'VII.', 'VIII.'],
    };
@endphp

@if (session('success'))
  <div class="alert alert-success alert-dismissible fade show py-2 px-3 small mb-3 no-print" role="alert">
    <i class="ti ti-circle-check me-1"></i> {{ session('success') }}
    <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
  </div>
@endif

<!-- ================= TOOLBAR PRATINJAU BERSIH ================= -->
<div class="card mb-4 no-print">
  <div class="card-body py-2 px-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div class="d-flex align-items-center gap-2">
        <a href="{{ route('form') }}" class="btn btn-sm btn-dlip-outline">
          <i class="ti ti-arrow-left"></i> Kembali
        </a>
        @if ($docId)
          <a href="{{ route('sppd.show', ['id' => $docId]) }}" class="btn btn-sm btn-dlip-outline">
            <i class="ti ti-clipboard-text"></i> Lihat SPPD
          </a>
          <a href="{{ route('invoice.show', ['id' => $docId]) }}" class="btn btn-sm btn-dlip-outline">
            <i class="ti ti-receipt"></i> Invoice Hotel
          </a>
        @endif
        <span class="text-muted small d-none d-md-inline">
          {{ $meta['kategori_label'] ?? 'Laporan Perjalanan Dinas' }}
          @if (!empty($meta['generator']))
            &bull; <span class="badge bg-success-subtle text-success fw-medium">{{ $meta['generator'] }}</span>
          @endif
        </span>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2">
        @if ($docId)
          <form action="{{ route('laporan.updateTemplate', ['id' => $docId]) }}" method="POST" class="d-inline-flex align-items-center gap-1">
            @csrf
            <select name="template_laporan" class="form-select form-select-sm" style="width: 185px;" onchange="this.form.submit()" title="Pilih Variasi Template Laporan">
              @foreach ($tplList as $tKey => $tMeta)
                <option value="{{ $tKey }}" {{ $tKey === $templateKode ? 'selected' : '' }}>
                  Template: {{ $tMeta['nama'] }}
                </option>
              @endforeach
            </select>
          </form>
        @endif

        <div class="btn-group btn-group-sm" role="group">
          <button type="button" class="btn btn-dlip-outline active" id="btnModeAll">Semua Halaman</button>
          <button type="button" class="btn btn-dlip-outline" id="btnModeSingle">Per Halaman</button>
        </div>

        @if ($docId)
          <button type="button" class="btn btn-sm btn-dlip-outline" data-bs-toggle="modal" data-bs-target="#editNarasiModal">
            <i class="ti ti-edit"></i> Sunting Narasi
          </button>

          <form action="{{ route('laporan.regenerate', ['id' => $docId]) }}" method="POST" class="d-inline"
                onsubmit="return confirm('Susun ulang seluruh narasi laporan dengan gaya panjang terpilih?')">
            @csrf
            <div class="input-group input-group-sm" style="width: auto;">
              <select name="gaya_panjang" class="form-select form-select-sm" style="width: 145px;" title="Pilih Panjang Narasi">
                @foreach ($depthList as $dKey => $dMeta)
                  <option value="{{ $dKey }}" {{ $dKey === $currentDepth ? 'selected' : '' }}>
                    {{ $dMeta['nama'] }}
                  </option>
                @endforeach
              </select>
              <button type="submit" class="btn btn-sm btn-dlip-outline">
                <i class="ti ti-refresh"></i> Generate Ulang
              </button>
            </div>
          </form>
        @endif

        <button type="button" onclick="window.print()" class="btn btn-sm btn-dlip">
          <i class="ti ti-printer"></i> Cetak
        </button>

        <a href="{{ route('laporan.kertas.pdf', ['id' => $docId]) }}" class="btn btn-sm btn-outline-danger">
          <i class="ti ti-file-type-pdf"></i> Unduh PDF
        </a>
      </div>
    </div>

    <div id="singlePageControls" class="d-none align-items-center justify-content-center gap-3 mt-2 pt-2 border-top">
      <button type="button" class="btn btn-sm btn-dlip-outline" onclick="prevPage()">
        <i class="ti ti-chevron-left"></i> Sebelumnya
      </button>
      <span class="small fw-semibold text-dark" id="pageIndicator">Halaman 1 dari 4</span>
      <button type="button" class="btn btn-sm btn-dlip-outline" onclick="nextPage()">
        Berikutnya <i class="ti ti-chevron-right"></i>
      </button>
    </div>
  </div>
</div>

<!-- ================= PRATINJAU KERTAS A4 RESMI ================= -->
<div class="word-viewer mode-all" id="wordViewer">
  <div class="laporan-cetak tpl-{{ $templateKode }}">

    <!-- ==================== HALAMAN 1: SAMPUL / COVER ==================== -->
    <div class="laporan-page cover-page active">
      <div class="cover-frame">
        <div class="cover-inner-frame">
        <div class="cover-main-title">LAPORAN PERJALANAN DINAS</div>
        <div class="cover-divider"></div>

        <div class="cover-subtitle-box">
          <div class="cover-kegiatan">{{ $meta['judul_upper'] ?? 'KEGIATAN PERJALANAN DINAS' }}</div>
          <div class="cover-lokasi">{{ $meta['tempat_upper'] ?? '-' }}</div>
          <div class="cover-tanggal">
            TANGGAL {{ mb_strtoupper($meta['periode'] ?? '-', 'UTF-8') }}
          </div>
        </div>

        <div class="cover-logo-wrap">
          <img src="{{ asset('images/logo-dlip.jpg') }}" alt="Logo Direktorat Jenderal Lahan dan Irigasi Pertanian" class="cover-logo">
        </div>

        <div class="cover-author-box">
          <div class="cover-author-label">Disusun Oleh:</div>
          @forelse ($pelaksana as $idx => $nama)
            <div class="cover-author-name">
              @if (count($pelaksana) > 1)
                {{ $idx + 1 }}. {{ $nama }}
              @else
                {{ $nama }}
              @endif
            </div>
          @empty
            <div class="cover-author-name">-</div>
          @endforelse
        </div>

        <div class="cover-instansi-box">
          <div class="cover-instansi-unit">{{ mb_strtoupper($unitKerja, 'UTF-8') }}</div>
          <div class="cover-instansi-year">{{ $meta['tahun'] ?? date('Y') }}</div>
        </div>
        </div>
      </div>
    </div>

    <table class="print-flow-table">
      <thead class="print-margin-head"><tr><td></td></tr></thead>
      <tfoot class="print-margin-foot"><tr><td></td></tr></tfoot>
      <tbody>
        <tr>
          <td class="print-flow-cell">
    <!-- ==================== BAGIAN ISI: KOP + IDENTITAS + BAB I, II, III ==================== -->
    <div class="laporan-page body-flow-page">
      <table class="kop-table">
        <tr>
          <td class="kop-logo-cell">
            <img src="{{ asset('images/logo-dlip.jpg') }}" alt="Logo" class="kop-logo">
          </td>
          <td class="kop-text-cell">
            <div class="kop-unit">{{ mb_strtoupper($unitKerja, 'UTF-8') }}</div>
            <div class="kop-address">
              Jl. Harsono RM No. 3, Ragunan, Pasar Minggu, Jakarta Selatan 12550<br>
              Laporan Pelaksanaan Perjalanan Dinas
            </div>
          </td>
        </tr>
      </table>
      <div class="kop-line-thick"></div>
      <div class="kop-line-thin"></div>

      <div class="doc-title-block">
        <div class="doc-title">LAPORAN PERJALANAN DINAS</div>
        <div class="doc-code">Nomor Referensi: {{ $meta['kode_dokumen'] ?? '-' }}</div>
      </div>

      <table class="meta-table">
        <tr>
          <td class="meta-label">Nama Pelaksana</td>
          <td class="meta-colon">:</td>
          <td class="meta-value">
            @if (count($pelaksana) > 1)
              <ol class="mb-0 ps-3">
                @foreach ($pelaksana as $nama)
                  <li>{{ $nama }}</li>
                @endforeach
              </ol>
            @else
              {{ $pelaksana[0] ?? '-' }}
            @endif
          </td>
        </tr>
        <tr>
          <td class="meta-label">Lokasi Tujuan</td>
          <td class="meta-colon">:</td>
          <td class="meta-value">{{ $meta['tempat_tujuan'] ?? '-' }}</td>
        </tr>
        <tr>
          <td class="meta-label">Waktu Pelaksanaan</td>
          <td class="meta-colon">:</td>
          <td class="meta-value">{{ $meta['periode'] ?? '-' }} ({{ $meta['durasi_text'] ?? '1 (satu) hari' }})</td>
        </tr>
        <tr>
          <td class="meta-label">Bidang / Kategori</td>
          <td class="meta-colon">:</td>
          <td class="meta-value">{{ $meta['kategori_label'] ?? 'Tugas Kedinasan' }}</td>
        </tr>
        <tr>
          <td class="meta-label">Maksud &amp; Tujuan</td>
          <td class="meta-colon">:</td>
          <td class="meta-value"><strong>{{ $meta['judul_kegiatan'] ?? '-' }}</strong></td>
        </tr>
      </table>

      <h5 class="bab-heading">{{ $secNumbers[0] }} PENDAHULUAN</h5>
      @foreach ($bab1Paras as $p)
        <p class="paragraf">{{ $p }}</p>
      @endforeach

      <h5 class="bab-heading">{{ $secNumbers[1] }} MAKSUD DAN TUJUAN</h5>
      @foreach ($bab2Paras as $p)
        <p class="paragraf">{{ $p }}</p>
      @endforeach
      @if (!empty($bab2['poin']))
        <ol class="laporan-list">
          @foreach ($bab2['poin'] as $poin)
            <li>{{ $poin }}</li>
          @endforeach
        </ol>
      @endif

      <h5 class="bab-heading">{{ $secNumbers[2] }} WAKTU, LOKASI, DAN PELAKSANA KEGIATAN</h5>
      @foreach ($bab3Paras as $p)
        <p class="paragraf">{{ $p }}</p>
      @endforeach

      <div class="page-footer-num">{{ $meta['kode_dokumen'] ?? '' }} &bull; {{ $unitKerja }}</div>
    </div>

    <!-- ==================== BAGIAN ISI LANJUTAN: BAB IV, V, VI ==================== -->
    <div class="laporan-page body-flow-page">
      <h5 class="bab-heading mt-0">{{ $secNumbers[3] }} URAIAN PELAKSANAAN DAN HASIL KEGIATAN LAPANGAN</h5>
      @forelse ($bab4Paras as $p)
        <p class="paragraf">{{ $p }}</p>
      @empty
        <p class="paragraf">Belum terdapat uraian hasil kegiatan lapangan.</p>
      @endforelse

      @if (!empty($bab4['poin_capaian']))
        <div class="sub-label">Ringkasan Capaian Utama:</div>
        <ol class="laporan-list">
          @foreach ($bab4['poin_capaian'] as $cap)
            <li>{{ $cap }}</li>
          @endforeach
        </ol>
      @endif

      <h5 class="bab-heading">{{ $secNumbers[4] }} PERMASALAHAN / KENDALA DAN EVALUASI</h5>
      @foreach ($bab5Paras as $p)
        <p class="paragraf">{{ $p }}</p>
      @endforeach

      @if (!empty($bab5['kendala']))
        <div class="sub-label">A. Kendala / Dinamika Lapangan:</div>
        <ol class="laporan-list">
          @foreach ($bab5['kendala'] as $k)
            <li>{{ $k }}</li>
          @endforeach
        </ol>
      @endif

      @if (!empty($bab5['upaya_penanganan']))
        <div class="sub-label">B. Upaya Penanganan dan Solusi:</div>
        <ol class="laporan-list">
          @foreach ($bab5['upaya_penanganan'] as $u)
            <li>{{ $u }}</li>
          @endforeach
        </ol>
      @endif

      <h5 class="bab-heading">{{ $secNumbers[5] }} KESIMPULAN DAN SARAN / TINDAK LANJUT</h5>
      @foreach ($bab6Paras as $p)
        <p class="paragraf">{{ $p }}</p>
      @endforeach

      @if (!empty($bab6['rekomendasi']))
        <div class="sub-label">Rekomendasi / Tindak Lanjut:</div>
        <ol class="laporan-list">
          @foreach ($bab6['rekomendasi'] as $rek)
            <li>{{ $rek }}</li>
          @endforeach
        </ol>
      @endif

      <div class="page-footer-num">{{ $meta['kode_dokumen'] ?? '' }} &bull; {{ $unitKerja }}</div>
    </div>

    <!-- ==================== BAGIAN PENUTUP: DOKUMENTASI + PENUTUP + TANDA TANGAN ==================== -->
    <div class="laporan-page body-flow-page">
      <h5 class="bab-heading mt-0">{{ $secNumbers[6] }} LAMPIRAN DOKUMENTASI KEGIATAN</h5>

      @if (!empty($dokumentasi))
        <div class="doc-grid">
          @foreach ($dokumentasi as $idx => $doc)
            <div class="doc-card">
              <div class="doc-img-box">
                <img src="{{ $doc['url'] }}" alt="Dokumentasi {{ $idx + 1 }}">
              </div>
              <div class="doc-caption">
                Gambar {{ $idx + 1 }}. Dokumentasi kegiatan {{ $meta['judul_kegiatan'] ?? 'lapangan' }} di {{ $meta['tempat_tujuan'] ?? '-' }}
              </div>
            </div>
          @endforeach
        </div>
      @else
        <div class="doc-empty-box">
          Belum terdapat foto dokumentasi yang dilampirkan pada laporan ini.
        </div>
      @endif

      <h5 class="bab-heading">{{ $secNumbers[7] }} PENUTUP</h5>
      @foreach ($penutupParas as $p)
        <p class="paragraf">{{ $p }}</p>
      @endforeach

      <table class="ttd-table">
        <tr>
          <td style="width: 48%;"></td>
          <td style="width: 52%; text-align: center;">
            <div>{{ $meta['tempat_tujuan'] ?? 'Jakarta' }}, {{ $meta['tanggal_ttd'] ?? date('d F Y') }}</div>
            <div class="fw-bold mt-1">Pelaksana Perjalanan Dinas,</div>

            @if (count($pelaksana) <= 1)
              <div style="height: 68px;"></div>
              <div class="ttd-name">{{ $pelaksana[0] ?? '' }}</div>
            @else
              <div class="mt-3 text-start">
                <table style="width: 100%; border-collapse: collapse; font-size: 11pt;">
                  @foreach ($pelaksana as $idx => $nama)
                    <tr>
                      <td style="padding: 8px 4px; width: 24px; vertical-align: top;">{{ $idx + 1 }}.</td>
                      <td style="padding: 8px 4px; vertical-align: top;"><strong>{{ $nama }}</strong></td>
                    </tr>
                  @endforeach
                </table>
              </div>
            @endif
          </td>
        </tr>
      </table>

      <div class="page-footer-num">{{ $meta['kode_dokumen'] ?? '' }} &bull; {{ $unitKerja }}</div>
    </div>
          </td>
        </tr>
      </tbody>
    </table>

  </div>
</div>

<!-- ================= MODAL SUNTING NARASI ================= -->
@if ($docId)
<div class="modal fade no-print" id="editNarasiModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <form action="{{ route('laporan.updateNarasi', ['id' => $docId]) }}" method="POST" class="modal-content">
      @csrf
      <div class="modal-header border-bottom">
        <h6 class="modal-title fw-bold mb-0">Sunting Narasi Laporan</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="row g-3 mb-3">
          <div class="col-md-5">
            <label class="form-label fw-semibold small">Nomor Referensi / Surat Tugas</label>
            <input type="text" name="kode_dokumen" class="form-control form-control-sm" value="{{ $meta['kode_dokumen'] ?? '' }}">
          </div>
          <div class="col-md-7">
            <label class="form-label fw-semibold small">Unit Kerja</label>
            <input type="text" name="unit_kerja" class="form-control form-control-sm" value="{{ $unitKerja }}">
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold small">I. Pendahuluan</label>
          <textarea name="bab1_pendahuluan" rows="4" class="form-control form-control-sm">{{ implode("\n", $bab1Paras) }}</textarea>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-5">
            <label class="form-label fw-semibold small">II. Maksud</label>
            <textarea name="bab2_uraian" rows="4" class="form-control form-control-sm">{{ implode("\n\n", $bab2Paras) }}</textarea>
          </div>
          <div class="col-md-7">
            <label class="form-label fw-semibold small">II. Poin Tujuan (1 baris = 1 poin)</label>
            <textarea name="bab2_poin" rows="4" class="form-control form-control-sm">{{ implode("\n", is_array($bab2['poin'] ?? null) ? $bab2['poin'] : $toParagraphs($bab2['poin'] ?? [])) }}</textarea>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold small">III. Ringkasan Pelaksanaan</label>
          <textarea name="bab3_ringkasan" rows="2" class="form-control form-control-sm">{{ implode("\n\n", $bab3Paras) }}</textarea>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-7">
            <label class="form-label fw-semibold small">IV. Uraian Hasil Kegiatan Lapangan</label>
            <textarea name="bab4_uraian" rows="5" class="form-control form-control-sm">{{ implode("\n", $bab4Paras) }}</textarea>
          </div>
          <div class="col-md-5">
            <label class="form-label fw-semibold small">IV. Poin Capaian Utama</label>
            <textarea name="bab4_capaian" rows="5" class="form-control form-control-sm">{{ implode("\n", is_array($bab4['poin_capaian'] ?? null) ? $bab4['poin_capaian'] : $toParagraphs($bab4['poin_capaian'] ?? [])) }}</textarea>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold small">V. Analisis Evaluasi</label>
          <textarea name="bab5_narasi" rows="3" class="form-control form-control-sm">{{ implode("\n\n", $bab5Paras) }}</textarea>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label fw-semibold small">V.A Kendala Lapangan</label>
            <textarea name="bab5_kendala" rows="3" class="form-control form-control-sm">{{ implode("\n", is_array($bab5['kendala'] ?? null) ? $bab5['kendala'] : $toParagraphs($bab5['kendala'] ?? [])) }}</textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold small">V.B Upaya Penanganan</label>
            <textarea name="bab5_upaya" rows="3" class="form-control form-control-sm">{{ implode("\n", is_array($bab5['upaya_penanganan'] ?? null) ? $bab5['upaya_penanganan'] : $toParagraphs($bab5['upaya_penanganan'] ?? [])) }}</textarea>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-5">
            <label class="form-label fw-semibold small">VI. Kesimpulan</label>
            <textarea name="bab6_kesimpulan" rows="3" class="form-control form-control-sm">{{ implode("\n\n", $bab6Paras) }}</textarea>
          </div>
          <div class="col-md-7">
            <label class="form-label fw-semibold small">VI. Saran / Tindak Lanjut</label>
            <textarea name="bab6_rekomendasi" rows="3" class="form-control form-control-sm">{{ implode("\n", is_array($bab6['rekomendasi'] ?? null) ? $bab6['rekomendasi'] : $toParagraphs($bab6['rekomendasi'] ?? [])) }}</textarea>
          </div>
        </div>

        <div class="mb-0">
          <label class="form-label fw-semibold small">VIII. Penutup</label>
          <textarea name="penutup" rows="3" class="form-control form-control-sm">{{ implode("\n\n", $penutupParas) }}</textarea>
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-dlip btn-sm px-3">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>
@endif

@push('css')
<style>
  .word-viewer {
    display: flex;
    justify-content: center;
    padding: 4px 0 36px;
  }

  .laporan-cetak {
    display: flex;
    flex-direction: column;
    gap: 24px;
    align-items: center;
  }

  .word-viewer.mode-single .laporan-page { display: none; }
  .word-viewer.mode-single .laporan-page.active { display: flex; }

  .laporan-page {
    position: relative;
    width: 210mm;
    min-height: 297mm;
    height: auto;
    background: #FFFFFF;
    padding: 20mm 22mm 16mm 24mm;
    font-family: "Times New Roman", Times, Georgia, serif;
    font-size: 11.5pt;
    color: #000000;
    line-height: 1.55;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.08);
    border: 1px solid #D1D5DB;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
  }

  .cover-page {
    padding: 16mm;
    display: flex;
    flex-direction: column;
  }

  .cover-frame {
    flex: 1;
    border: 2px solid #000000;
    padding: 0;
    display: flex;
    flex-direction: column;
  }

  .cover-inner-frame {
    flex: 1;
    padding: 22mm 14mm 16mm;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
  }

  /* Variasi Template 2: Bingkai Ganda Eksekutif */
  .tpl-bingkai_ganda .cover-frame { border: 3px solid #000000; padding: 4px; }
  .tpl-bingkai_ganda .cover-inner-frame { border: 1px solid #000000; padding: 20mm 13mm 14mm; }
  .tpl-bingkai_ganda .meta-table { border: none; border-top: 1px solid #000000; border-bottom: 1px solid #000000; }
  .tpl-bingkai_ganda .meta-table td { border-bottom: none; padding: 4px 6px; }
  .tpl-bingkai_ganda .bab-heading { border-bottom: none; text-align: center; letter-spacing: 0.4px; margin-top: 18px; }

  /* Variasi Template 3: Modern Formal (Minimalis) */
  .tpl-modern_rapi .cover-frame { border: none; border-top: 4px solid #000000; border-bottom: 4px solid #000000; }
  .tpl-modern_rapi .meta-label { background-color: #F3F4F6; border-right: 1px solid #000000; }
  .tpl-modern_rapi .bab-heading { border-left: 3.5px solid #000000; border-bottom: 0.5px solid #000000; padding-left: 8px; }
  .tpl-modern_rapi .paragraf { text-indent: 0; }

  /* Variasi Template 4: Naskah Dinas (A-H) */
  .tpl-ringkas_naskah .cover-frame { border: none; border-top: 4px double #000000; border-bottom: 4px double #000000; }
  .tpl-ringkas_naskah .meta-table { border-left: none; border-right: none; border-top: 1.5px solid #000000; border-bottom: 1.5px solid #000000; }
  .tpl-ringkas_naskah .meta-table td { border-bottom: 1px dashed #6B7280; }
  .tpl-ringkas_naskah .meta-table tr:last-child td { border-bottom: none; }
  .tpl-ringkas_naskah .paragraf { text-indent: 0; }

  .cover-main-title {
    font-size: 19pt;
    font-weight: 700;
    color: #000000;
    letter-spacing: 0.8px;
  }

  .cover-divider {
    width: 86px;
    height: 2.5px;
    background: #000000;
    margin: 14px auto 24px;
  }

  .cover-subtitle-box { max-width: 92%; }
  .cover-kegiatan { font-size: 13.5pt; font-weight: 700; line-height: 1.45; margin-bottom: 10px; color: #000000; }
  .cover-lokasi { font-size: 12pt; font-weight: 700; color: #000000; margin-bottom: 6px; }
  .cover-tanggal { font-size: 11pt; font-weight: 700; color: #000000; }

  .cover-logo-wrap { margin: 34px 0 30px; }
  .cover-logo { width: 175px; height: auto; }

  .cover-author-box { margin-bottom: auto; }
  .cover-author-label { font-size: 11pt; font-weight: 700; margin-bottom: 8px; color: #000000; }
  .cover-author-name { font-size: 12pt; font-weight: 700; line-height: 1.5; color: #000000; }

  .cover-instansi-box {
    margin-top: 28px;
    padding-top: 14px;
    border-top: 1px solid #000000;
    width: 100%;
  }
  .cover-instansi-unit { font-size: 12pt; font-weight: 700; color: #000000; }
  .cover-instansi-year { font-size: 11.5pt; font-weight: 700; margin-top: 3px; color: #000000; }

  .kop-table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
  .kop-logo-cell { width: 74px; vertical-align: middle; padding-right: 10px; }
  .kop-logo { width: 66px; height: auto; }
  .kop-text-cell { text-align: center; vertical-align: middle; }
  .kop-unit { font-size: 12pt; font-weight: 700; color: #000000; letter-spacing: 0.3px; }
  .kop-address { font-size: 8.8pt; color: #000000; line-height: 1.35; margin-top: 3px; }
  .kop-line-thick { height: 2.5px; background: #000000; }
  .kop-line-thin { height: 1px; background: #000000; margin-top: 2px; margin-bottom: 14px; }

  .doc-title-block { text-align: center; margin-bottom: 14px; }
  .doc-title { font-size: 13pt; font-weight: 700; text-decoration: underline; color: #000000; }
  .doc-code { font-size: 9.5pt; color: #000000; margin-top: 2px; }

  .meta-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 14px;
    font-size: 11pt;
    border: 1px solid #000000;
  }
  .meta-table td { padding: 6px 10px; vertical-align: top; border-bottom: 1px solid #000000; color: #000000; }
  .meta-label { width: 155px; font-weight: 700; color: #000000; }
  .meta-colon { width: 14px; text-align: center; }

  .bab-heading {
    font-family: "Times New Roman", Times, Georgia, serif;
    font-size: 11.5pt;
    font-weight: 700;
    color: #000000;
    margin-top: 16px;
    margin-bottom: 8px;
    border-bottom: 1px solid #000000;
    padding-bottom: 3px;
    page-break-after: avoid;
    break-after: avoid;
  }
  .sub-label { font-weight: 700; font-size: 11pt; margin-top: 8px; margin-bottom: 4px; color: #000000; }
  .paragraf { text-align: justify; text-indent: 32px; margin-bottom: 8px; line-height: 1.55; color: #000000; }
  .laporan-list { margin-top: 2px; margin-bottom: 10px; padding-left: 24px; text-align: justify; color: #000000; }
  .laporan-list li { margin-bottom: 4px; }

  .doc-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; margin: 12px 0 18px; }
  .doc-card { border: 1px solid #000000; padding: 8px; background: #FFFFFF; text-align: center; }
  .doc-img-box { width: 100%; height: 165px; overflow: hidden; display: flex; align-items: center; justify-content: center; background: #F8F9FA; }
  .doc-img-box img { width: 100%; height: 100%; object-fit: cover; }
  .doc-caption { font-size: 9pt; color: #000000; margin-top: 6px; line-height: 1.3; font-style: italic; }
  .doc-empty-box { border: 1px dashed #000000; padding: 18px; text-align: center; font-style: italic; color: #000000; margin: 12px 0 18px; font-size: 10.5pt; }

  .ttd-table { width: 100%; margin-top: 28px; border-collapse: collapse; font-size: 11.5pt; color: #000000; page-break-inside: avoid; }
  .ttd-name { font-weight: 700; text-decoration: underline; }
  .page-footer-num {
    margin-top: auto;
    padding-top: 6px;
    border-top: 0.5px solid #000000;
    text-align: right;
    font-size: 8.5pt;
    color: #000000;
  }

  .print-flow-table,
  .print-flow-table > tbody,
  .print-flow-table > tbody > tr,
  .print-flow-cell {
    display: flex;
    flex-direction: column;
    gap: 24px;
    width: 100%;
    border: none;
    padding: 0;
  }

  .print-margin-head,
  .print-margin-foot {
    display: none;
  }

  @media print {
    @page {
      size: A4 portrait;
      margin: 0;
    }
    body, html, .page-wrapper, .body-wrapper, .container-fluid {
      background: #FFFFFF !important;
      margin: 0 !important;
      padding: 0 !important;
    }
    .left-sidebar, .app-header, .no-print, .page-footer-num {
      display: none !important;
    }
    .word-viewer { padding: 0 !important; display: block !important; }
    .laporan-cetak { gap: 0 !important; display: block !important; }
    .print-flow-table {
      display: table !important;
      width: 100% !important;
      border-collapse: collapse !important;
    }
    .print-flow-table > tbody { display: table-row-group !important; }
    .print-flow-table > tbody > tr { display: table-row !important; }
    .print-flow-cell {
      display: table-cell !important;
      padding: 0 20mm 0 24mm !important;
    }
    .print-margin-head { display: table-header-group !important; }
    .print-margin-head td { height: 20mm; padding: 0; }
    .print-margin-foot { display: table-footer-group !important; }
    .print-margin-foot td { height: 18mm; padding: 0; }
    .laporan-page {
      display: block !important;
      width: 100% !important;
      min-height: auto !important;
      box-shadow: none !important;
      border: none !important;
      margin: 0 !important;
      padding: 0 !important;
    }
    .laporan-page.cover-page {
      display: flex !important;
      width: 210mm !important;
      height: 296mm !important;
      min-height: 296mm !important;
      padding: 14mm !important;
      box-sizing: border-box !important;
      page-break-after: always;
      break-after: page;
    }
    .doc-card, .ttd-table {
      break-inside: avoid;
      page-break-inside: avoid;
    }
  }
</style>
@endpush

@push('js')
<script>
let currentPage = 0;
const pages = document.querySelectorAll('.laporan-page');
const viewer = document.getElementById('wordViewer');
const singleControls = document.getElementById('singlePageControls');
const pageIndicator = document.getElementById('pageIndicator');
const btnModeAll = document.getElementById('btnModeAll');
const btnModeSingle = document.getElementById('btnModeSingle');

function showPage(index) {
    if (index < 0 || index >= pages.length) return;
    pages.forEach(p => p.classList.remove('active'));
    pages[index].classList.add('active');
    currentPage = index;
    if (pageIndicator) {
        pageIndicator.textContent = `Halaman ${currentPage + 1} dari ${pages.length}`;
    }
}

function nextPage() { showPage(currentPage + 1); }
function prevPage() { showPage(currentPage - 1); }

btnModeAll?.addEventListener('click', () => {
    viewer.classList.remove('mode-single');
    viewer.classList.add('mode-all');
    singleControls.classList.add('d-none');
    singleControls.classList.remove('d-flex');
    btnModeAll.classList.add('active');
    btnModeSingle.classList.remove('active');
});

btnModeSingle?.addEventListener('click', () => {
    viewer.classList.remove('mode-all');
    viewer.classList.add('mode-single');
    singleControls.classList.remove('d-none');
    singleControls.classList.add('d-flex');
    btnModeSingle.classList.add('active');
    btnModeAll.classList.remove('active');
    showPage(currentPage);
});

showPage(0);

if (new URLSearchParams(window.location.search).get('print') === '1') {
    window.addEventListener('load', () => {
        setTimeout(() => window.print(), 350);
    });
}
</script>
@endpush
@endsection
