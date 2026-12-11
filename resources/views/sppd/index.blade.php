@extends('layouts.partials.main')

@section('title', 'SPPD — Surat Perjalanan Dinas')
@section('page_heading', 'Surat Perjalanan Dinas (SPPD)')

@section('content')
<div class="d-flex flex-column gap-3">

  <div class="card">
    <div class="card-body p-4">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3 pb-3 border-bottom">
        <div>
          <h5 class="fw-bold mb-1">Daftar SPPD Otomatis</h5>
          <p class="text-muted small mb-0">
            Seluruh data di bawah terhubung langsung dari halaman <strong>Input Laporan</strong>. Pilih Pejabat Pembuat Komitmen (PPK), lalu cetak atau unduh PDF SPPD.
          </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
          <button type="button" class="btn btn-dlip-outline btn-sm" data-bs-toggle="modal" data-bs-target="#addPpkModal">
            <i class="ti ti-user-plus"></i> Tambah PPK
          </button>
          <a href="{{ route('form') }}" class="btn btn-dlip btn-sm">
            <i class="ti ti-plus"></i> Input Perjalanan Baru
          </a>
        </div>
      </div>

      @if ($sppdRows->isEmpty())
        <div class="text-center py-5 text-muted">
          <p class="mb-2 small">Belum ada data perjalanan dinas. Silakan isi data pada halaman Input Laporan terlebih dahulu.</p>
          <a href="{{ route('form') }}" class="btn btn-dlip btn-sm">Buka Halaman Input</a>
        </div>
      @else
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 small">
            <thead class="table-dlip-head">
              <tr>
                <th>Kegiatan &amp; Tujuan</th>
                <th>Pelaksana</th>
                <th>Waktu</th>
                <th style="min-width: 230px;">Pejabat Pembuat Komitmen (PPK)</th>
                <th class="text-end">Dokumen</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($sppdRows as $row)
                @php
                  $lap  = $row['laporan'];
                  $sppd = $row['sppd'];
                  $docId = (string) $lap->_id;
                  $pelaksanaNames = collect($sppd['pelaksana'])->pluck('nama')->implode(', ');
                @endphp
                <tr>
                  <td>
                    <div class="fw-semibold text-dark">{{ $sppd['maksud_tujuan'] }}</div>
                    <div class="text-muted" style="font-size: 0.76rem;">
                      <i class="ti ti-map-pin"></i> {{ $sppd['tempat_tujuan'] }}
                      @if (!empty($lap->nomor_spd))
                        &bull; <span class="text-dark fw-medium">{{ $lap->nomor_spd }}</span>
                      @endif
                    </div>
                  </td>
                  <td>
                    <div class="text-dark">{{ $pelaksanaNames }}</div>
                    <div class="text-muted" style="font-size: 0.74rem;">
                      {{ count($sppd['pelaksana']) }} lembar SPPD
                    </div>
                  </td>
                  <td class="text-nowrap">
                    <div>{{ $sppd['tanggal_berangkat'] }}</div>
                    <div class="text-muted" style="font-size: 0.74rem;">{{ $sppd['durasi_hari'] }} hari</div>
                  </td>
                  <td>
                    <select class="form-select form-select-sm ppk-inline-select" data-id="{{ $docId }}">
                      @foreach ($ppkList as $ppk)
                        <option value="{{ (string) $ppk->_id }}" {{ (string) $ppk->_id === $sppd['ppk']['id'] ? 'selected' : '' }}>
                          {{ $ppk->nama }}
                        </option>
                      @endforeach
                    </select>
                  </td>
                  <td class="text-end text-nowrap">
                    <a href="{{ route('sppd.show', ['id' => $docId]) }}" class="btn btn-sm btn-dlip py-1 px-2">
                      Lihat SPPD
                    </a>
                    <a href="{{ route('sppd.pdf', ['id' => $docId]) }}" class="btn btn-sm btn-dlip-outline py-1 px-2 ms-1" title="Unduh PDF SPPD">
                      <i class="ti ti-file-type-pdf"></i> PDF
                    </a>
                    <a href="{{ route('laporan.kertas', ['id' => $docId]) }}" class="btn btn-sm btn-dlip-outline py-1 px-2 ms-1" title="Lihat Laporan">
                      Laporan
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

<!-- Modal Tambah PPK Baru -->
<div class="modal fade" id="addPpkModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form action="{{ route('sppd.ppk.store') }}" method="POST" class="modal-content border-0 shadow">
      @csrf
      <div class="modal-header border-bottom">
        <h6 class="modal-title fw-bold mb-0">Tambah Pejabat Pembuat Komitmen (PPK)</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
          <input type="text" name="nama" class="form-control form-control-sm" placeholder="Contoh: Parwoto, S.Sos." required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">NIP <span class="text-danger">*</span></label>
          <input type="text" name="nip" class="form-control form-control-sm" placeholder="Contoh: 197507172001121001" required>
        </div>
        <div class="mb-0">
          <label class="form-label small fw-semibold">Unit / Jabatan Penandatangan</label>
          <input type="text" name="jabatan" class="form-control form-control-sm" value="Direktorat Jenderal Lahan dan Irigasi Pertanian">
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-dlip btn-sm px-3">Simpan PPK</button>
      </div>
    </form>
  </div>
</div>

@push('js')
<script>
const UPDATE_PPK_URL = "{{ route('sppd.updatePpk', ['id' => '__ID__']) }}";
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';

document.querySelectorAll('.ppk-inline-select').forEach(sel => {
    sel.addEventListener('change', async function () {
        const docId = this.dataset.id;
        const ppkId = this.value;
        this.disabled = true;
        try {
            const res = await fetch(UPDATE_PPK_URL.replace('__ID__', docId), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify({ ppk_id: ppkId }),
            });
            if (res.ok) {
                this.classList.add('border-success');
                setTimeout(() => this.classList.remove('border-success'), 1000);
            }
        } finally {
            this.disabled = false;
        }
    });
});
</script>
@endpush
@endsection
