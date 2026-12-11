@extends('layouts.partials.main')

@section('title', 'Lokasi & Pejabat Daerah')
@section('page_heading', 'Master Lokasi & Penanggung Jawab Daerah')

@section('content')
<div class="card">
  <div class="card-body p-4">

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3 pb-3 border-bottom">
      <div>
        <h5 class="fw-bold mb-1">Default Penanggung Jawab Tiap Daerah (Visum II SPPD)</h5>
        <p class="text-muted small mb-0">
          Saat Tempat Tujuan perjalanan dinas cocok dengan daerah di bawah, nama pejabat, NIP, dan jabatannya otomatis masuk ke halaman belakang SPPD (Bagian II), dan tetap bisa diubah manual per SPPD.
        </p>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <select id="filterPejabat" class="form-select form-select-sm" style="width: 185px;">
          <option value="filled">Sudah Ada Pejabat ({{ $lokasiList->filter(fn($l) => !empty($l->nama_pejabat))->count() }})</option>
          <option value="all">Semua Daerah ({{ $lokasiList->count() }})</option>
          <option value="empty">Belum Ada Pejabat ({{ $lokasiList->filter(fn($l) => empty($l->nama_pejabat))->count() }})</option>
        </select>
        <div class="input-group input-group-sm" style="width: 220px;">
          <span class="input-group-text bg-white border-end-0 text-muted"><i class="ti ti-search"></i></span>
          <input type="text" id="searchLokasi" class="form-control border-start-0" placeholder="Cari daerah atau pejabat...">
        </div>
        <button type="button" class="btn btn-dlip btn-sm px-3" data-bs-toggle="modal" data-bs-target="#addLokasiModal">
          <i class="ti ti-map-pin-plus"></i> Tambah Daerah
        </button>
      </div>
    </div>

    @if ($lokasiList->isEmpty())
      <div class="text-center py-5 text-muted">
        <p class="small mb-2">Belum ada data lokasi &amp; penanggung jawab daerah.</p>
        <button type="button" class="btn btn-dlip btn-sm" data-bs-toggle="modal" data-bs-target="#addLokasiModal">
          + Tambah Daerah Pertama
        </button>
      </div>
    @else
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small" id="lokasiTable">
          <thead class="table-dlip-head">
            <tr>
              <th style="width: 44px;">No</th>
              <th>Daerah / Lokasi Tujuan</th>
              <th>Nama Penanggung Jawab</th>
              <th>NIP</th>
              <th>Jabatan</th>
              <th>Instansi Daerah</th>
              <th class="text-end" style="width: 110px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($lokasiList as $idx => $lok)
              @php $hasPejabat = !empty($lok->nama_pejabat); @endphp
              <tr data-filled="{{ $hasPejabat ? '1' : '0' }}">
                <td class="text-muted">{{ $idx + 1 }}</td>
                <td class="fw-semibold text-dark">
                  <i class="ti ti-map-pin {{ $hasPejabat ? 'text-success' : 'text-muted' }}"></i> {{ $lok->lokasi }}
                </td>
                <td class="{{ $hasPejabat ? 'fw-medium text-dark' : 'text-muted fst-italic' }}">{{ $lok->nama_pejabat ?: 'Belum diisi' }}</td>
                <td><code>{{ $lok->nip ?: '-' }}</code></td>
                <td>{{ $lok->jabatan ?: '-' }}</td>
                <td class="text-muted">{{ $lok->instansi ?: '-' }}</td>
                <td class="text-end text-nowrap">
                  <button type="button"
                          class="btn btn-sm btn-dlip-outline py-0 px-2 btn-edit-lokasi"
                          data-id="{{ (string) $lok->_id }}"
                          data-lokasi="{{ $lok->lokasi }}"
                          data-nama="{{ $lok->nama_pejabat }}"
                          data-nip="{{ $lok->nip }}"
                          data-jabatan="{{ $lok->jabatan }}"
                          data-instansi="{{ $lok->instansi }}"
                          title="Edit">
                    <i class="ti ti-edit"></i>
                  </button>
                  <form action="{{ route('lokasi.destroy', ['id' => (string) $lok->_id]) }}" method="POST" class="d-inline"
                        onsubmit="return confirm('Hapus default pejabat untuk daerah {{ addslashes($lok->lokasi) }}?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2 ms-1" title="Hapus">
                      <i class="ti ti-trash"></i>
                    </button>
                  </form>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif

  </div>
</div>

<!-- Modal Tambah Lokasi & Pejabat -->
<div class="modal fade" id="addLokasiModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form action="{{ route('lokasi.store') }}" method="POST" class="modal-content border-0 shadow">
      @csrf
      <div class="modal-header border-bottom">
        <h6 class="modal-title fw-bold mb-0">Tambah Default Penanggung Jawab Daerah</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Nama Daerah / Lokasi Tujuan <span class="text-danger">*</span></label>
          <input type="text" name="lokasi" class="form-control form-control-sm" placeholder="Contoh: Lampung / Banjarmasin, Kalimantan Selatan" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Nama Penanggung Jawab &amp; Gelar <span class="text-danger">*</span></label>
          <input type="text" name="nama_pejabat" class="form-control form-control-sm" placeholder="Contoh: Witnu Susanto, S.P." required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">NIP</label>
          <input type="text" name="nip" class="form-control form-control-sm" placeholder="Contoh: 197502282007011001">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Jabatan <span class="text-danger">*</span></label>
          <input type="text" name="jabatan" class="form-control form-control-sm" placeholder="Contoh: Kepala Seksi Serealia" required>
        </div>
        <div class="mb-0">
          <label class="form-label small fw-semibold">Instansi / Dinas Daerah (Opsional)</label>
          <input type="text" name="instansi" class="form-control form-control-sm" placeholder="Contoh: Dinas Pertanian Provinsi Lampung">
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-dlip btn-sm px-3">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit Lokasi & Pejabat -->
<div class="modal fade" id="editLokasiModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form id="editLokasiForm" method="POST" class="modal-content border-0 shadow">
      @csrf
      @method('PUT')
      <div class="modal-header border-bottom">
        <h6 class="modal-title fw-bold mb-0">Edit Penanggung Jawab Daerah</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Nama Daerah / Lokasi Tujuan <span class="text-danger">*</span></label>
          <input type="text" name="lokasi" id="editLokNama" class="form-control form-control-sm" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Nama Penanggung Jawab &amp; Gelar <span class="text-danger">*</span></label>
          <input type="text" name="nama_pejabat" id="editLokPejabat" class="form-control form-control-sm" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">NIP</label>
          <input type="text" name="nip" id="editLokNip" class="form-control form-control-sm">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Jabatan <span class="text-danger">*</span></label>
          <input type="text" name="jabatan" id="editLokJabatan" class="form-control form-control-sm" required>
        </div>
        <div class="mb-0">
          <label class="form-label small fw-semibold">Instansi / Dinas Daerah (Opsional)</label>
          <input type="text" name="instansi" id="editLokInstansi" class="form-control form-control-sm">
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-dlip btn-sm px-3">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

@push('js')
<script>
const UPDATE_LOKASI_TPL = "{{ route('lokasi.update', ['id' => '__ID__']) }}";

document.querySelectorAll('.btn-edit-lokasi').forEach(btn => {
    btn.addEventListener('click', function () {
        document.getElementById('editLokasiForm').action = UPDATE_LOKASI_TPL.replace('__ID__', this.dataset.id);
        document.getElementById('editLokNama').value     = this.dataset.lokasi || '';
        document.getElementById('editLokPejabat').value  = this.dataset.nama || '';
        document.getElementById('editLokNip').value      = this.dataset.nip || '';
        document.getElementById('editLokJabatan').value  = this.dataset.jabatan || '';
        document.getElementById('editLokInstansi').value = this.dataset.instansi || '';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editLokasiModal')).show();
    });
});

function applyLokasiFilter() {
    const q = (document.getElementById('searchLokasi')?.value || '').toLowerCase().trim();
    const mode = document.getElementById('filterPejabat')?.value || 'filled';

    document.querySelectorAll('#lokasiTable tbody tr').forEach(tr => {
        const filled = tr.dataset.filled === '1';
        // Jika user mengetik pencarian, cari di seluruh 412 daerah otomatis!
        const matchMode = q !== '' || mode === 'all' || (mode === 'filled' && filled) || (mode === 'empty' && !filled);
        const matchText = q === '' || tr.innerText.toLowerCase().includes(q);
        tr.style.display = (matchMode && matchText) ? '' : 'none';
    });
}

document.getElementById('searchLokasi')?.addEventListener('input', applyLokasiFilter);
document.getElementById('filterPejabat')?.addEventListener('change', applyLokasiFilter);
applyLokasiFilter();
</script>
@endpush
@endsection
