@extends('layouts.partials.main')

@section('title', 'Invoice Hotel')
@section('page_heading', 'Invoice & Bill Penginapan Hotel')

@section('content')
<div class="card">
  <div class="card-body p-4">

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3 pb-3 border-bottom">
      <div>
        <h5 class="fw-bold mb-1 text-dark">Daftar Invoice Hotel Perjalanan Dinas</h5>
        <p class="text-muted small mb-0">
          Otomatis ditarik dari input perjalanan dinas (sama seperti Laporan &amp; SPPD). Anda dapat mengganti template dari <strong>{{ count($hotelCatalog) }} hotel</strong> dan mengatur <strong>harga kamar</strong> kapan saja.
        </p>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <form method="GET" action="{{ route('invoice.index') }}" class="d-flex gap-2">
          <div class="input-group input-group-sm" style="width: 245px;">
            <span class="input-group-text bg-white border-end-0 text-muted"><i class="ti ti-search"></i></span>
            <input type="text" name="q" value="{{ $searchQuery }}" class="form-control border-start-0" placeholder="Cari pelaksana, tujuan, hotel...">
          </div>
          @if ($searchQuery !== '')
            <a href="{{ route('invoice.index') }}" class="btn btn-sm btn-light">Reset</a>
          @endif
        </form>

        <a href="{{ route('form') }}" class="btn btn-sm btn-dlip-gold">
          <i class="ti ti-plus"></i> Input Perjalanan Baru
        </a>
      </div>
    </div>

    @if ($invoiceRows->isEmpty())
      <div class="text-center py-5 text-muted border rounded-3 bg-light">
        <i class="ti ti-building-skyscraper fs-8 d-block mb-2 text-muted"></i>
        <p class="mb-2 small">Belum ada data perjalanan dinas yang ditemukan.</p>
        <a href="{{ route('form') }}" class="btn btn-sm btn-dlip">Mulai Input Data</a>
      </div>
    @else
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-dlip-head">
            <tr>
              <th>Kegiatan &amp; Tujuan</th>
              <th>Pelaksana &amp; Kamar</th>
              <th>Check-In / Out</th>
              <th style="min-width: 220px;">Pilih Hotel</th>
              <th style="width: 155px;">Harga / Malam</th>
              <th class="text-end">Aksi Invoice</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($invoiceRows as $row)
              @php
                $lap = $row['laporan'];
                $inv = $row['invoice'];
                $docId = (string) $lap->_id;
                $folioSummary = collect($inv['folios'])->map(fn ($f) => $f['room_no'] . ' (' . $f['invoice_no'] . ')')->implode(', ');
                $namaList = is_array($lap->nama) ? $lap->nama : [];
              @endphp
              <tr data-doc-id="{{ $docId }}">
                <td>
                  <div class="fw-semibold text-dark">{{ $lap->maksud_tujuan ?: 'Kegiatan Perjalanan Dinas' }}</div>
                  <div class="text-muted" style="font-size: 0.75rem;">
                    <i class="ti ti-map-pin"></i> {{ $lap->tempat_tujuan ?: '-' }}
                  </div>
                </td>

                <td>
                  <div class="fw-medium text-dark">{{ count($namaList) ? implode(', ', $namaList) : '-' }}</div>
                  <div class="text-muted" style="font-size: 0.73rem;">
                    Kamar &amp; No: <code>{{ $folioSummary }}</code>
                  </div>
                </td>

                <td class="text-nowrap">
                  <div class="text-dark">{{ $inv['arrival_id'] }}</div>
                  <div class="text-muted" style="font-size: 0.74rem;">
                    s.d. {{ $inv['departure_id'] }} ({{ $inv['nights_count'] }} mlm)
                  </div>
                </td>

                <td>
                  <select class="form-select form-select-sm js-quick-hotel" data-url="{{ route('invoice.quickUpdate', ['id' => $docId]) }}" style="font-size: 0.78rem;">
                    @foreach ($hotelCatalog as $slug => $hInfo)
                      <option value="{{ $slug }}" {{ $slug === $inv['hotel_kode'] ? 'selected' : '' }}>
                        {{ $hInfo['nama'] }}
                      </option>
                    @endforeach
                  </select>
                </td>

                <td>
                  <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light px-2" style="font-size: 0.74rem;">Rp</span>
                    <input type="text" class="form-control js-quick-rate" data-url="{{ route('invoice.quickUpdate', ['id' => $docId]) }}" value="{{ $inv['harga_display'] }}" style="font-size: 0.78rem;">
                  </div>
                </td>

                <td class="text-end text-nowrap">
                  <a href="{{ route('invoice.show', ['id' => $docId]) }}" class="btn btn-sm btn-dlip py-1 px-2" style="font-size: 0.78rem;">
                    <i class="ti ti-eye"></i> Lihat
                  </a>
                  <a href="{{ route('invoice.pdf', ['id' => $docId]) }}" class="btn btn-sm btn-outline-danger py-1 px-2 ms-1" style="font-size: 0.78rem;">
                    <i class="ti ti-file-type-pdf"></i> PDF
                  </a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif

  </div>
</div>

<!-- Toast Notifikasi -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
  <div id="invToast" class="toast align-items-center text-bg-dark border-0 shadow" role="alert">
    <div class="d-flex">
      <div class="toast-body small" id="invToastMsg">Tersimpan.</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>
  </div>
</div>

@push('js')
<script>
const INV_CSRF = document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}";

function notifyInv(msg) {
    const el = document.getElementById('invToast');
    document.getElementById('invToastMsg').textContent = msg;
    bootstrap.Toast.getOrCreateInstance(el, { delay: 2200 }).show();
}

async function postQuickInvoice(url, payload) {
    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': INV_CSRF,
            },
            body: JSON.stringify(payload),
        });
        const json = await res.json();
        if (res.ok && json.ok) {
            notifyInv(`Diperbarui: ${json.hotel_nama} (Rp ${json.harga_display}/malam)`);
            return json;
        }
        notifyInv('Gagal memperbarui invoice.');
    } catch (e) {
        notifyInv('Gagal menghubungi server.');
    }
    return null;
}

document.querySelectorAll('.js-quick-hotel').forEach(sel => {
    sel.addEventListener('change', async function () {
        const tr = this.closest('tr');
        const rateInput = tr.querySelector('.js-quick-rate');
        const json = await postQuickInvoice(this.dataset.url, { hotel_kode: this.value });
        if (json && rateInput && !rateInput.dataset.touched) {
            rateInput.value = json.harga_display;
        }
    });
});

let rateTimers = new WeakMap();
document.querySelectorAll('.js-quick-rate').forEach(inp => {
    inp.addEventListener('input', function () {
        this.dataset.touched = '1';
        clearTimeout(rateTimers.get(this));
        rateTimers.set(this, setTimeout(() => {
            postQuickInvoice(this.dataset.url, { harga_kamar: this.value });
        }, 700));
    });
});
</script>
@endpush
@endsection
