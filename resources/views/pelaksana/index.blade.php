@extends('layouts.partials.main')

@section('title', 'Data Pelaksana')
@section('page_heading', 'Master Data Pelaksana')

@section('content')
<div class="card">
  <div class="card-body p-4">

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3 pb-3 border-bottom">
      <div>
        <h5 class="fw-bold mb-1">Daftar Pelaksana (Nama &amp; NIP)</h5>
        <p class="text-muted small mb-0">
          Simpan data pegawai/pelaksana di sini agar tinggal dipilih saat input laporan, dan NIP, pangkat/golongan, serta jabatannya otomatis terisi di SPPD.
        </p>
      </div>
      <div class="d-flex align-items-center gap-2">
        <div class="input-group input-group-sm" style="width: 220px;">
          <span class="input-group-text bg-white border-end-0 text-muted"><i class="ti ti-search"></i></span>
          <input type="text" id="searchPelaksana" class="form-control border-start-0" placeholder="Cari nama / NIP...">
        </div>
        <button type="button" class="btn btn-dlip btn-sm px-3" data-bs-toggle="modal" data-bs-target="#addPelaksanaModal">
          <i class="ti ti-user-plus"></i> Tambah Pelaksana
        </button>
      </div>
    </div>

    @if ($pelaksanaList->isEmpty())
      <div class="text-center py-5 text-muted">
        <i class="ti ti-users fs-8 d-block mb-2"></i>
        <p class="small mb-2">Belum ada data pelaksana tersimpan di database <code>laporan_dinas.pelaksana</code>.</p>
        <button type="button" class="btn btn-dlip btn-sm" data-bs-toggle="modal" data-bs-target="#addPelaksanaModal">
          + Tambah Pelaksana Pertama
        </button>
      </div>
    @else
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small" id="pelaksanaTable">
          <thead class="table-dlip-head">
            <tr>
              <th style="width: 44px;">No</th>
              <th>Nama Lengkap</th>
              <th>NIP</th>
              <th>Pangkat / Golongan</th>
              <th>Jabatan / Instansi</th>
              <th style="width: 90px;">Tingkat</th>
              <th class="text-end" style="width: 120px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($pelaksanaList as $idx => $p)
              <tr>
                <td class="text-muted">{{ $idx + 1 }}</td>
                <td class="fw-semibold text-dark">{{ $p->nama }}</td>
                <td><code>{{ $p->nip ?: '-' }}</code></td>
                <td>{{ $p->pangkat_golongan ?: '-' }}</td>
                <td>{{ $p->jabatan ?: '-' }}</td>
                <td>{{ $p->tingkat_biaya ?: 'C' }}</td>
                <td class="text-end text-nowrap">
                  <button type="button"
                          class="btn btn-sm btn-dlip-outline py-0 px-2 btn-edit-pelaksana"
                          data-id="{{ (string) $p->_id }}"
                          data-nama="{{ $p->nama }}"
                          data-nip="{{ $p->nip === '-' ? '' : $p->nip }}"
                          data-pangkat="{{ $p->pangkat_golongan }}"
                          data-jabatan="{{ $p->jabatan }}"
                          data-tingkat="{{ $p->tingkat_biaya ?: 'C' }}"
                          title="Edit">
                    <i class="ti ti-edit"></i>
                  </button>
                  <form action="{{ route('pelaksana.destroy', ['id' => (string) $p->_id]) }}" method="POST" class="d-inline"
                        onsubmit="return confirm('Hapus data pelaksana {{ addslashes($p->nama) }}?')">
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

<!-- Modal Tambah Pelaksana -->
<div class="modal fade" id="addPelaksanaModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form action="{{ route('pelaksana.store') }}" method="POST" class="modal-content border-0 shadow">
      @csrf
      <div class="modal-header border-bottom">
        <h6 class="modal-title fw-bold mb-0">Tambah Data Pelaksana</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
          <input type="text" name="nama" class="form-control form-control-sm" placeholder="Contoh: Bimo Ario Utomo, S.P." required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">NIP (Opsional)</label>
          <input type="text" name="nip" class="form-control form-control-sm" placeholder="Kosongkan jika non-PNS">
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-8">
            <label class="form-label small fw-semibold">Pangkat / Golongan (Opsional)</label>
            <input type="text" name="pangkat_golongan" class="form-control form-control-sm" placeholder="Contoh: III/a Penata Muda">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Tingkat Biaya</label>
            <input type="text" name="tingkat_biaya" class="form-control form-control-sm" value="C">
          </div>
        </div>
        <div class="mb-0">
          <label class="form-label small fw-semibold">Jabatan / Instansi (Opsional)</label>
          <input type="text" name="jabatan" class="form-control form-control-sm" placeholder="Contoh: Anggota Tim/Pelaksana, Ditjen Lahan dan Irigasi Pertanian">
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-dlip btn-sm px-3">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit Pelaksana -->
<div class="modal fade" id="editPelaksanaModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form id="editPelaksanaForm" method="POST" class="modal-content border-0 shadow">
      @csrf
      @method('PUT')
      <div class="modal-header border-bottom">
        <h6 class="modal-title fw-bold mb-0">Edit Data Pelaksana</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
          <input type="text" name="nama" id="editNama" class="form-control form-control-sm" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">NIP</label>
          <input type="text" name="nip" id="editNip" class="form-control form-control-sm">
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-8">
            <label class="form-label small fw-semibold">Pangkat / Golongan</label>
            <input type="text" name="pangkat_golongan" id="editPangkat" class="form-control form-control-sm">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Tingkat Biaya</label>
            <input type="text" name="tingkat_biaya" id="editTingkat" class="form-control form-control-sm">
          </div>
        </div>
        <div class="mb-0">
          <label class="form-label small fw-semibold">Jabatan / Instansi</label>
          <input type="text" name="jabatan" id="editJabatan" class="form-control form-control-sm">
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
const UPDATE_URL_TPL = "{{ route('pelaksana.update', ['id' => '__ID__']) }}";

document.querySelectorAll('.btn-edit-pelaksana').forEach(btn => {
    btn.addEventListener('click', function () {
        document.getElementById('editPelaksanaForm').action = UPDATE_URL_TPL.replace('__ID__', this.dataset.id);
        document.getElementById('editNama').value    = this.dataset.nama || '';
        document.getElementById('editNip').value     = this.dataset.nip || '';
        document.getElementById('editPangkat').value = this.dataset.pangkat || '';
        document.getElementById('editJabatan').value = this.dataset.jabatan || '';
        document.getElementById('editTingkat').value = this.dataset.tingkat || 'C';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editPelaksanaModal')).show();
    });
});

document.getElementById('searchPelaksana')?.addEventListener('input', function () {
    const q = this.value.toLowerCase().trim();
    document.querySelectorAll('#pelaksanaTable tbody tr').forEach(tr => {
        tr.style.display = (q === '' || tr.innerText.toLowerCase().includes(q)) ? '' : 'none';
    });
});
</script>
@endpush
@endsection
