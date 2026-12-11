@extends('layouts.partials.main')

@section('title', 'Daftar Laporan')
@section('page_heading', 'Laporan Perjalanan Dinas')

@section('content')
<div class="d-flex flex-column gap-3">

  <div class="card">
    <div class="card-body p-4">

      <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3 pb-3 border-bottom">
        <div>
          <h5 class="fw-bold mb-1 text-dark">Daftar Laporan Perjalanan Dinas</h5>
          <p class="text-muted small mb-2">
            Seluruh laporan tersambung langsung dari halaman <strong>Input Laporan</strong>. Pilih template naskah dinas dari <strong>4 variasi resmi</strong>, buka pratinjau A4, atau unduh PDF.
          </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
          <form method="GET" action="{{ route('laporan.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group input-group-sm" style="width: 240px;">
              <span class="input-group-text bg-white border-end-0 text-muted"><i class="ti ti-search"></i></span>
              <input type="text" name="q" value="{{ $searchQuery }}" class="form-control border-start-0" placeholder="Cari kegiatan, pelaksana, tujuan...">
            </div>
            <select name="status" class="form-select form-select-sm" style="width: 140px;" onchange="this.form.submit()">
              <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
              <option value="final" {{ $statusFilter === 'final' ? 'selected' : '' }}>Final</option>
              <option value="draft" {{ $statusFilter === 'draft' ? 'selected' : '' }}>Draft</option>
            </select>
            @if ($searchQuery !== '' || $statusFilter !== 'all')
              <a href="{{ route('laporan.index') }}" class="btn btn-sm btn-light">Reset</a>
            @endif
          </form>

          <a href="{{ route('form') }}" class="btn btn-sm btn-dlip-gold">
            <i class="ti ti-plus"></i> Input Perjalanan Baru
          </a>
          @if ($stats['total'] > 0)
            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#confirmDeleteAllLaporanModal" title="Hapus seluruh data laporan">
              <i class="ti ti-trash"></i> Hapus Semua
            </button>
          @endif
        </div>
      </div>

      @if ($laporanRows->isEmpty())
        <div class="text-center py-5 text-muted border rounded-3 bg-light">
          <i class="ti ti-file-description fs-8 d-block mb-2 text-muted"></i>
          <p class="mb-2 small">Belum ada data laporan perjalanan dinas yang sesuai.</p>
          <a href="{{ route('form') }}" class="btn btn-sm btn-dlip">Mulai Input Data</a>
        </div>
      @else
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 small">
            <thead class="table-dlip-head">
              <tr>
                <th>Kegiatan &amp; Tujuan</th>
                <th>Pelaksana</th>
                <th>Waktu</th>
                <th>Status</th>
                <th style="min-width: 225px;">Template Laporan</th>
                <th class="text-end">Dokumen</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($laporanRows as $row)
                @php
                  $lap = $row['laporan'];
                  $docId = (string) $lap->_id;
                  $isFinal = ($lap->status ?? 'draft') === 'final';
                  $namaList = is_array($lap->nama) ? $lap->nama : [];
                @endphp
                <tr data-doc-id="{{ $docId }}">
                  <td>
                    <div class="fw-semibold text-dark">{{ $lap->maksud_tujuan ?: 'Kegiatan Perjalanan Dinas' }}</div>
                    <div class="text-muted" style="font-size: 0.75rem;">
                      <i class="ti ti-map-pin"></i> {{ $lap->tempat_tujuan ?: '-' }}
                      @if (!empty($lap->nomor_spd))
                        &bull; <span class="text-dark fw-medium">{{ $lap->nomor_spd }}</span>
                      @endif
                      &bull; <span>{{ $row['kategori_label'] }}</span>
                    </div>
                  </td>

                  <td>
                    <div class="fw-medium text-dark">{{ count($namaList) ? implode(', ', $namaList) : '-' }}</div>
                    <div class="text-muted" style="font-size: 0.73rem;">
                      {{ count($namaList) }} pelaksana
                    </div>
                  </td>

                  <td class="text-nowrap">
                    <div class="text-dark">{{ $row['tanggal_mulai_fmt'] }}</div>
                    <div class="text-muted" style="font-size: 0.74rem;">
                      @if ($row['tanggal_selesai_fmt'] !== '-' && $row['tanggal_selesai_fmt'] !== $row['tanggal_mulai_fmt'])
                        s.d. {{ $row['tanggal_selesai_fmt'] }} ({{ $row['durasi_hari'] }} hr)
                      @else
                        {{ $row['durasi_hari'] }} hari
                      @endif
                    </div>
                  </td>

                  <td>
                    @if ($isFinal)
                      <span class="badge rounded-pill px-2 py-1 fw-semibold" style="background: #DCFCE7; color: #166534;">Final</span>
                    @else
                      <span class="badge rounded-pill px-2 py-1 fw-semibold" style="background: #FEF3C7; color: #92400E;">Draft</span>
                    @endif
                  </td>

                  <td>
                    <select class="form-select form-select-sm js-quick-template" data-url="{{ route('laporan.updateTemplate', ['id' => $docId]) }}" style="font-size: 0.78rem;">
                      @foreach ($templates as $tplKode => $tplInfo)
                        <option value="{{ $tplKode }}" {{ $tplKode === $row['template_kode'] ? 'selected' : '' }}>
                          {{ $tplInfo['nama'] }}
                        </option>
                      @endforeach
                    </select>
                  </td>

                  <td class="text-end text-nowrap">
                    <a href="{{ route('laporan.kertas', ['id' => $docId]) }}" class="btn btn-sm btn-dlip py-1 px-2" style="font-size: 0.78rem;">
                      <i class="ti ti-eye"></i> Lihat Laporan
                    </a>
                    <a href="{{ route('laporan.kertas.pdf', ['id' => $docId]) }}" class="btn btn-sm btn-outline-danger py-1 px-2 ms-1" style="font-size: 0.78rem;" title="Unduh PDF A4 Laporan">
                      <i class="ti ti-file-type-pdf"></i> PDF
                    </a>
                    <a href="{{ route('sppd.show', ['id' => $docId]) }}" class="btn btn-sm btn-dlip-outline py-1 px-2 ms-1" style="font-size: 0.78rem;" title="Buka SPPD">
                      SPPD
                    </a>
                    <a href="{{ route('invoice.show', ['id' => $docId]) }}" class="btn btn-sm btn-dlip-outline py-1 px-2 ms-1" style="font-size: 0.78rem;" title="Buka Invoice Hotel">
                      Invoice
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

</div>

<!-- Modal Konfirmasi Hapus Semua -->
@if ($stats['total'] > 0)
<div class="modal fade" id="confirmDeleteAllLaporanModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form action="{{ route('laporan.destroyAll') }}" method="POST" class="modal-content border-0 shadow">
      @csrf
      @method('DELETE')
      <div class="modal-header border-bottom bg-danger-subtle text-danger">
        <h6 class="modal-title fw-bold mb-0"><i class="ti ti-alert-triangle me-1"></i> Konfirmasi Hapus Semua Data</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <p class="mb-2 small">
          Anda akan menghapus <strong>{{ $stats['total'] }}</strong> data perjalanan dinas secara permanen, termasuk seluruh dokumen <strong>Laporan</strong>, <strong>SPPD</strong>, <strong>Invoice Hotel</strong>, dan foto dokumentasi.
        </p>
        <p class="mb-0 text-danger small fw-semibold">
          Tindakan ini tidak dapat dibatalkan. Lanjutkan menghapus semua data?
        </p>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-danger btn-sm px-3">
          <i class="ti ti-trash me-1"></i> Ya, Hapus Semua
        </button>
      </div>
    </form>
  </div>
</div>
@endif

<!-- Toast Notifikasi -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
  <div id="lapToast" class="toast align-items-center text-bg-dark border-0 shadow" role="alert">
    <div class="d-flex">
      <div class="toast-body small" id="lapToastMsg">Tersimpan.</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>
  </div>
</div>

@push('js')
<script>
const LAP_CSRF = document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}";

function notifyLap(msg) {
    const el = document.getElementById('lapToast');
    document.getElementById('lapToastMsg').textContent = msg;
    bootstrap.Toast.getOrCreateInstance(el, { delay: 2200 }).show();
}

document.querySelectorAll('.js-quick-template').forEach(sel => {
    sel.addEventListener('change', async function () {
        const url = this.dataset.url;
        const tpl = this.value;
        this.disabled = true;
        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': LAP_CSRF,
                },
                body: JSON.stringify({ template_laporan: tpl }),
            });
            const json = await res.json();
            if (res.ok && json.ok) {
                this.classList.add('border-success');
                setTimeout(() => this.classList.remove('border-success'), 1000);
                notifyLap(`Template laporan diubah ke "${json.template_nama}"`);
            } else {
                notifyLap(json.message || 'Gagal mengubah template laporan.');
            }
        } catch (e) {
            notifyLap('Gagal menghubungi server.');
        } finally {
            this.disabled = false;
        }
    });
});
</script>
@endpush
@endsection
