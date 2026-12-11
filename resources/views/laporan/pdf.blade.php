<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Laporan Perjalanan Dinas — {{ $report['meta']['judul_kegiatan'] ?? 'Direktorat Jenderal Lahan dan Irigasi Pertanian' }}</title>
  <style>
    @page {
      size: A4 portrait;
      margin: 20mm 20mm 20mm 24mm;
    }

    body {
      font-family: "Times New Roman", Times, serif;
      font-size: 11.5pt;
      color: #000000;
      line-height: 1.5;
      margin: 0;
      padding: 0;
    }

    .page-break { page-break-after: always; }

    .cover-wrapper {
      border: 2px solid #000000;
      padding: 0;
      text-align: center;
      min-height: 230mm;
    }

    .cover-inner-frame {
      padding: 30px 26px 24px;
    }

    h3.bab {
      font-size: 11.5pt;
      font-weight: bold;
      color: #000000;
      margin: 14px 0 6px;
      padding-bottom: 2px;
      border-bottom: 1px solid #000000;
      page-break-after: avoid;
    }

    .doc-table { width: 100%; border-collapse: separate; border-spacing: 8px; margin: 8px 0 14px; }
    .doc-table tr { page-break-inside: avoid; }

    /* Variasi 4 Template Laporan */
    body.tpl-bingkai_ganda .cover-wrapper { border: 3px solid #000000; padding: 4px; }
    body.tpl-bingkai_ganda .cover-inner-frame { border: 1px solid #000000; padding: 26px 22px 20px; min-height: 215mm; }
    body.tpl-bingkai_ganda .meta-table { border: none; border-top: 1px solid #000000; border-bottom: 1px solid #000000; }
    body.tpl-bingkai_ganda .meta-table td { border-bottom: none; padding: 4px 6px; }
    body.tpl-bingkai_ganda h3.bab { border-bottom: none; text-align: center; margin-top: 18px; }

    body.tpl-modern_rapi .cover-wrapper { border: none; border-top: 4px solid #000000; border-bottom: 4px solid #000000; }
    body.tpl-modern_rapi .meta-label { background-color: #F3F4F6; border-right: 1px solid #000000; }
    body.tpl-modern_rapi h3.bab { border-left: 3.5px solid #000000; border-bottom: 0.5px solid #000000; padding-left: 8px; }
    body.tpl-modern_rapi p.paragraf { text-indent: 0; }

    body.tpl-ringkas_naskah .cover-wrapper { border: none; border-top: 4px double #000000; border-bottom: 4px double #000000; }
    body.tpl-ringkas_naskah .meta-table { border-left: none; border-right: none; border-top: 1.5px solid #000000; border-bottom: 1.5px solid #000000; }
    body.tpl-ringkas_naskah .meta-table td { border-bottom: 1px dashed #6B7280; }
    body.tpl-ringkas_naskah .meta-table tr:last-child td { border-bottom: none; }
    body.tpl-ringkas_naskah p.paragraf { text-indent: 0; }

    .cover-title { font-size: 19pt; font-weight: bold; color: #000000; margin-top: 10px; }
    .cover-divider { width: 86px; height: 2.5px; background-color: #000000; margin: 14px auto 22px; }
    .cover-kegiatan { font-size: 13.5pt; font-weight: bold; line-height: 1.45; margin-bottom: 10px; color: #000000; }
    .cover-lokasi { font-size: 12pt; font-weight: bold; color: #000000; margin-bottom: 6px; }
    .cover-periode { font-size: 11pt; font-weight: bold; color: #000000; }
    .cover-logo { margin: 34px 0 30px; }
    .cover-logo img { width: 165px; height: auto; }
    .cover-author-title { font-size: 11pt; font-weight: bold; color: #000000; margin-bottom: 6px; }
    .cover-author-name { font-size: 12pt; font-weight: bold; line-height: 1.5; color: #000000; }
    .cover-footer { margin-top: 52px; padding-top: 14px; border-top: 1px solid #000000; }
    .cover-unit { font-size: 11.5pt; font-weight: bold; color: #000000; }
    .cover-year { font-size: 11.5pt; font-weight: bold; margin-top: 3px; color: #000000; }

    .kop-table { width: 100%; border-collapse: collapse; margin-bottom: 5px; }
    .kop-logo-td { width: 72px; vertical-align: middle; }
    .kop-logo-td img { width: 64px; height: auto; }
    .kop-text-td { text-align: center; vertical-align: middle; }
    .kop-unit { font-size: 11.5pt; font-weight: bold; color: #000000; }
    .kop-address { font-size: 8.5pt; color: #000000; line-height: 1.3; margin-top: 3px; }
    .kop-line-1 { border-top: 2.5px solid #000000; margin-top: 4px; }
    .kop-line-2 { border-top: 1px solid #000000; margin-top: 2px; margin-bottom: 14px; }

    .doc-heading { text-align: center; margin-bottom: 12px; }
    .doc-heading-title { font-size: 12.5pt; font-weight: bold; text-decoration: underline; color: #000000; }
    .doc-heading-code { font-size: 9.5pt; color: #000000; margin-top: 2px; }

    .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 10.5pt; border: 1px solid #000000; }
    .meta-table td { padding: 5px 8px; vertical-align: top; border-bottom: 1px solid #000000; color: #000000; }
    .meta-label { width: 140px; font-weight: bold; color: #000000; }
    .meta-colon { width: 12px; text-align: center; }

    h3.bab { font-size: 11.5pt; font-weight: bold; color: #000000; margin: 14px 0 6px; padding-bottom: 2px; border-bottom: 1px solid #000000; }
    .sub-label { font-weight: bold; font-size: 11pt; margin: 8px 0 4px; color: #000000; }
    p.paragraf { text-align: justify; text-indent: 28px; margin: 0 0 7px; line-height: 1.5; color: #000000; }
    ol.laporan-list, ul.laporan-list { margin: 2px 0 10px; padding-left: 22px; text-align: justify; color: #000000; }
    ol.laporan-list li, ul.laporan-list li { margin-bottom: 4px; }

    .doc-table { width: 100%; border-collapse: separate; border-spacing: 8px; margin: 8px 0 14px; }
    .doc-td { width: 50%; border: 1px solid #000000; padding: 6px; text-align: center; vertical-align: top; background-color: #FFFFFF; }
    .doc-td img { max-width: 100%; max-height: 165px; width: auto; height: auto; }
    .doc-caption { font-size: 8.5pt; font-style: italic; color: #000000; margin-top: 5px; line-height: 1.3; }
    .doc-empty { border: 1px dashed #000000; padding: 14px; text-align: center; font-style: italic; color: #000000; font-size: 10pt; margin: 10px 0 14px; }

    .ttd-table { width: 100%; margin-top: 26px; border-collapse: collapse; page-break-inside: avoid; color: #000000; }
    .ttd-name { font-weight: bold; text-decoration: underline; }
  </style>
@php
    $meta      = $report['meta'] ?? [];
    $bab1      = $report['bab1_pendahuluan'] ?? [];
    $bab2      = $report['bab2_maksud_tujuan'] ?? ['uraian' => '', 'poin' => []];
    $bab3      = $report['bab3_pelaksanaan'] ?? ['ringkasan' => '', 'pihak_terkait' => []];
    $bab4      = $report['bab4_hasil_kegiatan'] ?? ['uraian' => [], 'poin_capaian' => []];
    $bab5      = $report['bab5_evaluasi'] ?? ['narasi' => '', 'kendala' => [], 'upaya_penanganan' => []];
    $bab6      = $report['bab6_kesimpulan_saran'] ?? ['kesimpulan' => '', 'rekomendasi' => []];
    $penutup   = $report['penutup'] ?? '';
    $pelaksana = $meta['pelaksana'] ?? ($data['nama'] ?? []);
    $unitKerja = $meta['unit_kerja'] ?? 'Direktorat Jenderal Lahan dan Irigasi Pertanian';

    $templateKode = $meta['template_laporan'] ?? ($data['template_laporan'] ?? 'klasik_resmi');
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
</head>
<body class="tpl-{{ $templateKode }}">

<!-- HALAMAN 1: SAMPUL -->
<div class="cover-wrapper page-break">
  <div class="cover-inner-frame">
  <div class="cover-title">LAPORAN PERJALANAN DINAS</div>
  <div class="cover-divider"></div>

  <div class="cover-kegiatan">{{ $meta['judul_upper'] ?? 'KEGIATAN PERJALANAN DINAS' }}</div>
  <div class="cover-lokasi">{{ $meta['tempat_upper'] ?? '-' }}</div>
  <div class="cover-periode">TANGGAL {{ mb_strtoupper($meta['periode'] ?? '-', 'UTF-8') }}</div>

  <div class="cover-logo">
    @if (!empty($logoDataUri))
      <img src="{{ $logoDataUri }}" alt="Logo Direktorat Jenderal Lahan dan Irigasi Pertanian">
    @endif
  </div>

  <div class="cover-author-title">Disusun Oleh:</div>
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

  <div class="cover-footer">
    <div class="cover-unit">{{ mb_strtoupper($unitKerja, 'UTF-8') }}</div>
    <div class="cover-year">{{ $meta['tahun'] ?? date('Y') }}</div>
  </div>
  </div>
</div>

<!-- HALAMAN 2+: KOP & BAB I - III -->
<table class="kop-table">
  <tr>
    <td class="kop-logo-td">
      @if (!empty($logoDataUri))
        <img src="{{ $logoDataUri }}" alt="Logo">
      @endif
    </td>
    <td class="kop-text-td">
      <div class="kop-unit">{{ mb_strtoupper($unitKerja, 'UTF-8') }}</div>
      <div class="kop-address">
        Jl. Harsono RM No. 3, Ragunan, Pasar Minggu, Jakarta Selatan 12550<br>
        Laporan Pelaksanaan Perjalanan Dinas
      </div>
    </td>
  </tr>
</table>
<div class="kop-line-1"></div>
<div class="kop-line-2"></div>

<div class="doc-heading">
  <div class="doc-heading-title">LAPORAN PERJALANAN DINAS</div>
  <div class="doc-heading-code">Nomor Referensi: {{ $meta['kode_dokumen'] ?? '-' }}</div>
</div>

<table class="meta-table">
  <tr>
    <td class="meta-label">Nama Pelaksana</td>
    <td class="meta-colon">:</td>
    <td>
      @if (count($pelaksana) > 1)
        @foreach ($pelaksana as $idx => $nama)
          <div>{{ $idx + 1 }}. {{ $nama }}</div>
        @endforeach
      @else
        {{ $pelaksana[0] ?? '-' }}
      @endif
    </td>
  </tr>
  <tr>
    <td class="meta-label">Lokasi Tujuan</td>
    <td class="meta-colon">:</td>
    <td>{{ $meta['tempat_tujuan'] ?? '-' }}</td>
  </tr>
  <tr>
    <td class="meta-label">Waktu Pelaksanaan</td>
    <td class="meta-colon">:</td>
    <td>{{ $meta['periode'] ?? '-' }} ({{ $meta['durasi_text'] ?? '1 (satu) hari' }})</td>
  </tr>
  <tr>
    <td class="meta-label">Bidang / Kategori</td>
    <td class="meta-colon">:</td>
    <td>{{ $meta['kategori_label'] ?? 'Tugas Kedinasan' }}</td>
  </tr>
  <tr>
    <td class="meta-label">Maksud &amp; Tujuan</td>
    <td class="meta-colon">:</td>
    <td><strong>{{ $meta['judul_kegiatan'] ?? '-' }}</strong></td>
  </tr>
</table>

<h3 class="bab">{{ $secNumbers[0] }} PENDAHULUAN</h3>
@foreach ($bab1Paras as $p)
  <p class="paragraf">{{ $p }}</p>
@endforeach

<h3 class="bab">{{ $secNumbers[1] }} MAKSUD DAN TUJUAN</h3>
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

<h3 class="bab">{{ $secNumbers[2] }} WAKTU, LOKASI, DAN PELAKSANA KEGIATAN</h3>
@foreach ($bab3Paras as $p)
  <p class="paragraf">{{ $p }}</p>
@endforeach

<h3 class="bab">{{ $secNumbers[3] }} URAIAN PELAKSANAAN DAN HASIL KEGIATAN LAPANGAN</h3>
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

<h3 class="bab">{{ $secNumbers[4] }} PERMASALAHAN / KENDALA DAN EVALUASI</h3>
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

<h3 class="bab">{{ $secNumbers[5] }} KESIMPULAN DAN SARAN / TINDAK LANJUT</h3>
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

<h3 class="bab">{{ $secNumbers[6] }} LAMPIRAN DOKUMENTASI KEGIATAN</h3>

@if (!empty($dokumentasiPdf))
  <table class="doc-table">
    @foreach (array_chunk($dokumentasiPdf, 2) as $rowIdx => $pair)
      <tr>
        @foreach ($pair as $colIdx => $doc)
          @php $num = ($rowIdx * 2) + $colIdx + 1; @endphp
          <td class="doc-td">
            <img src="{{ $doc['data_uri'] }}" alt="Dokumentasi {{ $num }}">
            <div class="doc-caption">
              Gambar {{ $num }}. Dokumentasi kegiatan {{ $meta['judul_kegiatan'] ?? 'lapangan' }} di {{ $meta['tempat_tujuan'] ?? '-' }}
            </div>
          </td>
        @endforeach
        @if (count($pair) === 1)
          <td style="width: 50%; border: none;"></td>
        @endif
      </tr>
    @endforeach
  </table>
@else
  <div class="doc-empty">
    Tidak terdapat lampiran foto dokumentasi pada laporan perjalanan dinas ini.
  </div>
@endif

<h3 class="bab">{{ $secNumbers[7] }} PENUTUP</h3>
@foreach ($penutupParas as $p)
  <p class="paragraf">{{ $p }}</p>
@endforeach

<table class="ttd-table">
  <tr>
    <td style="width: 48%;"></td>
    <td style="width: 52%; text-align: center;">
      <div>{{ $meta['tempat_tujuan'] ?? 'Jakarta' }}, {{ $meta['tanggal_ttd'] ?? date('d F Y') }}</div>
      <div style="font-weight: bold; margin-top: 4px;">Pelaksana Perjalanan Dinas,</div>

      @if (count($pelaksana) <= 1)
        <div style="height: 68px;"></div>
        <div class="ttd-name">{{ $pelaksana[0] ?? '' }}</div>
      @else
        <table style="width: 100%; border-collapse: collapse; margin-top: 14px; font-size: 10.5pt; text-align: left;">
          @foreach ($pelaksana as $idx => $nama)
            <tr>
              <td style="padding: 8px 4px; width: 22px; vertical-align: top;">{{ $idx + 1 }}.</td>
              <td style="padding: 8px 4px; vertical-align: top;"><strong>{{ $nama }}</strong></td>
            </tr>
          @endforeach
        </table>
      @endif
    </td>
  </tr>
</table>

</body>
</html>
