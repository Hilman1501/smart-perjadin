@extends('layouts.partials.main')

@section('title', 'Invoice Hotel — ' . ($invoice['hotel']['nama'] ?? 'Perjalanan Dinas'))
@section('page_heading', 'Pratinjau Invoice / Bill Hotel')

@section('content')
@php
    $docId = $invoice['laporan_id'];
    $hk    = $invoice['hotel_kode'];
    $hotel = $invoice['hotel'];
@endphp

@if (session('success'))
  <div class="alert alert-success alert-dismissible fade show py-2 px-3 small mb-3 no-print" role="alert">
    <i class="ti ti-circle-check me-1"></i> {{ session('success') }}
    <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
  </div>
@endif

<!-- ================= TOOLBAR PRATINJAU INVOICE HOTEL ================= -->
<div class="card mb-4 no-print">
  <div class="card-body py-3 px-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
      <!-- Navigasi Lintas Dokumen -->
      <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('invoice.index') }}" class="btn btn-sm btn-dlip-outline">
          <i class="ti ti-arrow-left"></i> Daftar Invoice
        </a>
        <a href="{{ route('laporan.kertas', ['id' => $docId]) }}" class="btn btn-sm btn-dlip-outline">
          <i class="ti ti-file-text"></i> Lihat Laporan
        </a>
        <a href="{{ route('sppd.show', ['id' => $docId]) }}" class="btn btn-sm btn-dlip-outline">
          <i class="ti ti-clipboard-text"></i> Lihat SPPD
        </a>
      </div>

      <!-- Tombol Aksi Utama -->
      <div class="d-flex flex-wrap align-items-center gap-2">
        <form action="{{ route('invoice.quickUpdate', ['id' => $docId]) }}" method="POST" class="d-inline">
          @csrf
          <input type="hidden" name="randomize" value="1">
          <button type="submit" class="btn btn-sm btn-dlip-outline" title="Buat nomor invoice baru yang unik & variasikan nomor kamar">
            <i class="ti ti-arrows-shuffle"></i> Acak No. Kamar &amp; Invoice
          </button>
        </form>

        <button type="button" class="btn btn-sm btn-dlip-outline" data-bs-toggle="modal" data-bs-target="#editInvoiceModal">
          <i class="ti ti-edit"></i> Edit Detail Invoice
        </button>

        <button type="button" onclick="window.print()" class="btn btn-sm btn-dlip">
          <i class="ti ti-printer"></i> Cetak Invoice
        </button>

        <a href="{{ route('invoice.pdf', ['id' => $docId]) }}" class="btn btn-sm btn-outline-danger">
          <i class="ti ti-file-type-pdf"></i> Unduh PDF Invoice
        </a>
      </div>
    </div>

    <!-- Baris Ganti Hotel, Harga Kamar, & Mode Kamar Langsung -->
    <form action="{{ route('invoice.quickUpdate', ['id' => $docId]) }}" method="POST" class="row g-2 align-items-end mt-2 pt-2 border-top">
      @csrf
      <div class="col-md-5">
        <label class="form-label small fw-semibold text-muted mb-1">Pilih Template Hotel ({{ count($hotelCatalog) }} Hotel Tersedia)</label>
        <select name="hotel_kode" class="form-select form-select-sm" onchange="this.form.submit()">
          @foreach ($hotelCatalog as $slug => $hInfo)
            <option value="{{ $slug }}" {{ $slug === $hk ? 'selected' : '' }}>
              {{ $hInfo['nama'] }} ({{ $hInfo['kota'] }})
            </option>
          @endforeach
        </select>
      </div>

      <div class="col-md-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <label class="form-label small fw-semibold text-muted mb-0">Harga Kamar / Malam</label>
          @if (count($invoice['pelaksana_rates'] ?? []) > 1)
            <a class="small text-decoration-none fw-semibold" style="font-size: 0.72rem; color: #14532D;" data-bs-toggle="collapse" href="#collapsePerPersonRates" role="button">
              Harga per orang &#9662;
            </a>
          @endif
        </div>
        <div class="input-group input-group-sm">
          <span class="input-group-text bg-light">Rp</span>
          <input type="text" name="harga_kamar" class="form-control" value="{{ $invoice['harga_display'] }}" placeholder="650.000 / pisah koma">
        </div>
      </div>

      <div class="col-md-2">
        <label class="form-label small fw-semibold text-muted mb-1">Pengaturan Kamar</label>
        <select name="room_mode" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="auto" {{ $invoice['room_mode'] === 'auto' ? 'selected' : '' }}>Otomatis Variatif</option>
          <option value="per_orang" {{ $invoice['room_mode'] === 'per_orang' ? 'selected' : '' }}>1 Invoice / Orang</option>
          <option value="twin" {{ $invoice['room_mode'] === 'twin' ? 'selected' : '' }}>Sharing (Twin 2 Org)</option>
        </select>
      </div>

      <div class="col-md-2">
        <button type="submit" class="btn btn-sm btn-dlip-gold w-100">
          <i class="ti ti-check"></i> Terapkan
        </button>
      </div>
    </form>

    @if (count($invoice['pelaksana_rates'] ?? []) > 1)
      <div class="collapse {{ !empty($invoice['has_multi_rates']) ? 'show' : '' }} mt-2 pt-2 border-top" id="collapsePerPersonRates">
        <form action="{{ route('invoice.quickUpdate', ['id' => $docId]) }}" method="POST">
          @csrf
          <div class="d-flex flex-wrap align-items-end gap-2">
            @foreach ($invoice['pelaksana_rates'] as $pr)
              <div style="min-width: 195px; flex: 1 1 195px;">
                <label class="form-label mb-1 text-muted text-truncate d-block" style="font-size: 0.74rem;" title="{{ $pr['raw_name'] }}">
                  <strong>{{ $loop->iteration }}. {{ $pr['clean_name'] }}</strong>
                </label>
                <div class="input-group input-group-sm">
                  <span class="input-group-text bg-light">Rp</span>
                  <input type="text" name="person_rates[]" class="form-control" value="{{ $pr['rate_fmt'] }}" placeholder="650.000">
                </div>
              </div>
            @endforeach
            <div>
              <button type="submit" class="btn btn-sm btn-dlip px-3">
                <i class="ti ti-device-floppy"></i> Simpan Harga per Orang
              </button>
            </div>
          </div>
        </form>
      </div>
    @endif
  </div>
</div>

<!-- ================= TUMPUKAN KERTAS A4 INVOICE HOTEL ================= -->
<div class="inv-viewer">
  <div class="inv-stack">
    @foreach ($invoice['folios'] as $fIdx => $folio)
      @if (count($invoice['folios']) > 1)
        <div class="inv-person-banner no-print">
          <span>
            <strong>Lembar Invoice {{ $fIdx + 1 }} dari {{ count($invoice['folios']) }}:</strong>
            {{ $folio['guest_name'] }}{{ !empty($folio['secondary_guest']) ? ' & ' . $folio['secondary_guest'] : '' }}
            &bull; Kamar <strong>{{ $folio['room_no'] }}</strong> ({{ $folio['room_type'] ?? $hotel['room_type'] }})
            &bull; Tarif <strong>Rp {{ number_format($folio['rate'], 0, ',', '.') }}</strong>/mlm
            &bull; No. <code>{{ $folio['invoice_no'] }}</code>
          </span>
          <a href="{{ route('invoice.pdf', ['id' => $docId, 'folio' => $folio['index']]) }}" class="btn btn-sm btn-dlip-outline py-0 px-2">
            <i class="ti ti-file-type-pdf"></i> PDF Lembar Ini
          </a>
        </div>
      @endif

      <div class="inv-paper-sheet">
        <div class="inv-page">
          @include('invoice.partials.folio', ['invoice' => $invoice, 'folio' => $folio])
        </div>
      </div>
    @endforeach
  </div>
</div>

<!-- ================= MODAL EDIT DETAIL INVOICE HOTEL ================= -->
<div class="modal fade no-print" id="editInvoiceModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <form action="{{ route('invoice.update', ['id' => $docId]) }}" method="POST" class="modal-content border-0 shadow">
      @csrf
      <div class="modal-header border-bottom">
        <div>
          <h6 class="modal-title fw-bold mb-0">Edit Detail Invoice Hotel</h6>
          <small class="text-muted">Sesuaikan nomor invoice, nomor kamar, nama tamu, kasir, atau tanggal menginap.</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body p-4">
        <div class="row g-3 mb-4 pb-3 border-bottom">
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Pilih Hotel</label>
            <select name="hotel_kode" class="form-select form-select-sm">
              @foreach ($hotelCatalog as $slug => $hInfo)
                <option value="{{ $slug }}" {{ $slug === $hk ? 'selected' : '' }}>
                  {{ $hInfo['nama'] }} ({{ $hInfo['kota'] }})
                </option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Harga Kamar Default</label>
            <input type="text" name="harga_kamar" class="form-control form-control-sm" value="{{ $invoice['harga_display'] }}">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Mode Kamar</label>
            <select name="room_mode" class="form-select form-select-sm">
              <option value="auto" {{ $invoice['room_mode'] === 'auto' ? 'selected' : '' }}>Otomatis Variatif</option>
              <option value="per_orang" {{ $invoice['room_mode'] === 'per_orang' ? 'selected' : '' }}>1 Invoice / Orang</option>
              <option value="twin" {{ $invoice['room_mode'] === 'twin' ? 'selected' : '' }}>Sharing (Twin 2 Org)</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Tanggal Check-In (Arrival)</label>
            <input type="date" name="custom_arrival" class="form-control form-control-sm" value="{{ $invoice['arrival_raw'] }}">
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Tanggal Check-Out (Departure)</label>
            <input type="date" name="custom_departure" class="form-control form-control-sm" value="{{ $invoice['departure_raw'] }}">
          </div>
        </div>

        @foreach ($invoice['folios'] as $fIdx => $folio)
          <div class="border rounded-3 p-3 mb-3 bg-light-subtle js-folio-edit-card">
            <div class="fw-bold small text-dark mb-2">
              <i class="ti ti-receipt me-1"></i> Lembar Invoice #{{ $fIdx + 1 }}
            </div>
            <div class="row g-2">
              <div class="col-md-2">
                <label class="form-label small mb-1">Sapaan</label>
                <select name="folios[{{ $fIdx }}][title]" class="form-select form-select-sm">
                  @foreach (['Mr', 'Mrs', 'Ms'] as $t)
                    <option value="{{ $t }}" {{ ($folio['title'] ?? 'Mr') === $t ? 'selected' : '' }}>{{ $t }}.</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-5">
                <label class="form-label small mb-1">Nama Tamu Utama</label>
                <input type="text" name="folios[{{ $fIdx }}][guest_name]" class="form-control form-control-sm" value="{{ $folio['guest_name'] }}">
              </div>
              <div class="col-md-5">
                <label class="form-label small mb-1">Tamu Kedua Sekamar (Opsional - Santika)</label>
                <input type="text" name="folios[{{ $fIdx }}][secondary_guest]" class="form-control form-control-sm" value="{{ $folio['secondary_guest'] ?? '' }}" placeholder="Kosongkan jika 1 nama">
              </div>

              <div class="col-md-3">
                <label class="form-label small mb-1">Nomor Kamar</label>
                <input type="text" name="folios[{{ $fIdx }}][room_no]" class="form-control form-control-sm" value="{{ $folio['room_no'] }}">
              </div>
              <div class="col-md-3">
                <label class="form-label small mb-1">No. Invoice / Bill</label>
                <input type="text" name="folios[{{ $fIdx }}][invoice_no]" class="form-control form-control-sm" value="{{ $folio['invoice_no'] }}">
              </div>
              <div class="col-md-3">
                <label class="form-label small mb-1">No. Folio</label>
                <input type="text" name="folios[{{ $fIdx }}][folio_no]" class="form-control form-control-sm" value="{{ $folio['folio_no'] }}">
              </div>
              <div class="col-md-3">
                <label class="form-label small mb-1">Harga / Malam (Rp)</label>
                <input type="text" name="folios[{{ $fIdx }}][rate]" class="form-control form-control-sm js-folio-rate-input" value="{{ number_format($folio['rate'], 0, ',', '.') }}">
              </div>

              <div class="col-md-4">
                <label class="form-label small mb-1">Tipe Kamar (Sesuai Tarif)</label>
                <div class="input-group input-group-sm">
                  <select class="form-select form-select-sm js-room-tier-select" style="max-width: 118px;" title="Pilih preset tipe kamar untuk mengisi tipe & harga referensi">
                    <option value="">Preset...</option>
                    @foreach (($hotel['room_tiers'] ?? []) as $tier)
                      <option value="{{ $tier['label'] }}" data-ref-rate="{{ number_format($tier['ref_rate'], 0, ',', '.') }}" {{ ($folio['room_type'] ?? '') === $tier['label'] ? 'selected' : '' }}>
                        {{ $tier['label'] }} (Rp {{ number_format($tier['ref_rate'], 0, ',', '.') }})
                      </option>
                    @endforeach
                  </select>
                  <input type="text" name="folios[{{ $fIdx }}][room_type]" class="form-control form-control-sm js-folio-roomtype-input" value="{{ $folio['room_type'] ?? '' }}">
                </div>
              </div>
              <div class="col-md-4">
                <label class="form-label small mb-1">Kode Reservasi</label>
                <input type="text" name="folios[{{ $fIdx }}][res_code]" class="form-control form-control-sm" value="{{ $folio['res_code'] ?? '' }}">
              </div>
              <div class="col-md-4">
                <label class="form-label small mb-1">Kasir / Printed By</label>
                <input type="text" name="folios[{{ $fIdx }}][cashier]" class="form-control form-control-sm" value="{{ $folio['cashier'] ?? '' }}">
              </div>

              @if ($hk === 'the_alana_sentul' && !empty($folio['guest_rows']))
                <div class="col-12 mt-2 pt-2 border-top">
                  <div class="small fw-semibold mb-2">Rincian Baris Tamu (The Alana Sentul):</div>
                  @foreach ($folio['guest_rows'] as $gIdx => $gr)
                    <div class="row g-2 mb-2">
                      <div class="col-md-6">
                        <input type="text" name="folios[{{ $fIdx }}][guest_rows][{{ $gIdx }}][guest_name]" class="form-control form-control-sm" value="{{ $gr['guest_name'] }}" placeholder="Nama Tamu">
                      </div>
                      <div class="col-md-3">
                        <input type="text" name="folios[{{ $fIdx }}][guest_rows][{{ $gIdx }}][room_no]" class="form-control form-control-sm" value="{{ $gr['room_no'] }}" placeholder="No. Kamar / -">
                      </div>
                      <div class="col-md-3">
                        <input type="text" name="folios[{{ $fIdx }}][guest_rows][{{ $gIdx }}][rate]" class="form-control form-control-sm" value="{{ number_format($gr['rate'], 0, ',', '.') }}" placeholder="Harga / Malam">
                      </div>
                    </div>
                  @endforeach
                </div>
              @endif
            </div>
          </div>
        @endforeach
      </div>

      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-dlip btn-sm px-4">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

@push('css')
<style>
  @include('invoice.partials.styles')

  .inv-viewer {
    display: flex;
    justify-content: center;
    padding-bottom: 40px;
  }

  .inv-stack {
    display: flex;
    flex-direction: column;
    gap: 24px;
    width: 100%;
    max-width: 210mm;
  }

  .inv-person-banner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-left: 4px solid #14532D;
    border-radius: 8px;
    padding: 8px 14px;
    font-size: 0.82rem;
    color: #1E293B;
    margin-bottom: -14px;
  }

  .inv-paper-sheet {
    width: 210mm;
    min-height: 297mm;
    margin: 0 auto;
    padding: 8mm 10mm;
    background: #FFFFFF;
    box-shadow: 0 8px 28px rgba(15, 23, 42, 0.10);
    border: 1px solid #E2E8F0;
    box-sizing: border-box;
  }

  @media screen and (max-width: 991.98px) {
    .inv-paper-sheet {
      width: 100%;
      min-height: auto;
      padding: 14px;
      overflow-x: auto;
    }
    .inv-page {
      height: auto !important;
      min-height: 0 !important;
    }
    .inv-footer-bottom,
    .inv-footer-bottom-tight {
      position: static !important;
      margin-top: 28px !important;
    }
  }

  @media print {
    @page {
      size: A4 portrait;
      margin: 0;
    }
    body, html, .page-wrapper, .body-wrapper, .body-wrapper-inner, .container-fluid {
      background: #FFFFFF !important;
      margin: 0 !important;
      padding: 0 !important;
      width: 100% !important;
    }
    .no-print, .left-sidebar, .app-header, footer, .app-footer {
      display: none !important;
    }
    .inv-viewer, .inv-stack {
      display: block !important;
      max-width: 100% !important;
      padding: 0 !important;
    }
    .inv-paper-sheet {
      width: 210mm !important;
      height: 296mm !important;
      min-height: 296mm !important;
      padding: 8mm 10mm !important;
      margin: 0 auto !important;
      border: none !important;
      box-shadow: none !important;
      box-sizing: border-box !important;
      overflow: hidden !important;
      page-break-after: always;
      break-after: page;
    }
    .inv-paper-sheet:last-child {
      page-break-after: auto;
      break-after: auto;
    }
    .inv-page {
      width: 100% !important;
      height: 280mm !important;
      min-height: 280mm !important;
      position: relative !important;
    }
    .inv-footer-bottom {
      position: absolute !important;
      left: 8mm !important;
      right: 8mm !important;
      bottom: 4mm !important;
      margin-top: 0 !important;
    }
    .inv-footer-bottom-tight {
      position: absolute !important;
      left: 6mm !important;
      right: 6mm !important;
      bottom: 3mm !important;
      margin-top: 0 !important;
    }
  }
</style>
@endpush

@push('js')
<script>
document.querySelectorAll('.js-room-tier-select').forEach(sel => {
    sel.addEventListener('change', function () {
        const card = this.closest('.js-folio-edit-card');
        if (!card || !this.value) return;
        const typeInp = card.querySelector('.js-folio-roomtype-input');
        const rateInp = card.querySelector('.js-folio-rate-input');
        const refRate = this.selectedOptions[0]?.dataset.refRate || '';
        if (typeInp) typeInp.value = this.value;
        if (rateInp && refRate) rateInp.value = refRate;
    });
});
</script>
@endpush
@endsection
