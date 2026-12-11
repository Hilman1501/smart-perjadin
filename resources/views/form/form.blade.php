@extends('layouts.partials.main')

@section('title', 'Input Laporan')
@section('page_heading', 'Input & Generate Laporan')

@section('content')
<div class="card" id="laporanCard">
  <div class="card-body p-4">

    <!-- Header Ringkas & Toolbar Bersih -->
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
      <div>
        <h5 class="fw-bold mb-1 text-dark">Daftar Laporan Perjalanan Dinas</h5>
        <p class="text-muted small mb-0">
          Klik <strong>+ Input Baru</strong> untuk mengisi lewat form, atau tempel langsung dari Excel ke tabel. Perubahan tersimpan otomatis.
        </p>
        <div class="nav-help mt-1">
          Pindah kolom: <kbd>&larr;</kbd> <kbd>&rarr;</kbd> <kbd>&uarr;</kbd> <kbd>&darr;</kbd> atau <kbd>Tab</kbd>
          &bull; Kolom tanggal: klik / <kbd>Enter</kbd> untuk buka kalender
        </div>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <button type="button" class="btn btn-dlip-gold btn-sm px-3" data-bs-toggle="modal" data-bs-target="#quickInputModal">
          <i class="ti ti-plus"></i> Input Baru
        </button>
        <button type="button" class="btn btn-dlip-outline btn-sm" id="addRow">
          + Baris Excel
        </button>
        <button type="button" class="btn btn-dlip-outline btn-sm" id="btnBatchGenerate">
          Generate Semua Draft
        </button>
        <button type="button" class="btn btn-dlip-outline btn-sm" data-bs-toggle="modal" data-bs-target="#quickAddPelaksanaModal" title="Tambah Master Nama & NIP Pelaksana">
          <i class="ti ti-user-plus"></i> + Pelaksana
        </button>
        <button type="button" class="btn btn-outline-danger btn-sm" id="btnOpenDeleteAllModal" data-bs-toggle="modal" data-bs-target="#confirmDeleteAllModal" title="Hapus seluruh data laporan">
          <i class="ti ti-trash"></i> Hapus Semua
        </button>
      </div>
    </div>

    <!-- Bar Pencarian & Filter Sederhana -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-3 border-bottom">
      <div class="d-flex align-items-center gap-2">
        <div class="input-group input-group-sm" style="width: 260px;">
          <span class="input-group-text bg-white border-end-0 text-muted"><i class="ti ti-search"></i></span>
          <input type="text" id="searchInput" class="form-control border-start-0" placeholder="Cari nama, lokasi, atau kegiatan...">
        </div>
        <select id="statusFilter" class="form-select form-select-sm" style="width: 135px;">
          <option value="all">Semua Status</option>
          <option value="draft">Draft</option>
          <option value="final">Final</option>
        </select>
      </div>

      <div class="text-muted small" id="tableSummary">
        Total: <strong id="statTotal">{{ $laporanList->count() }}</strong> data
        &bull; Final: <strong id="statFinal" style="color:#1B5E3A;">{{ $laporanList->filter(fn ($i) => ($i->status ?? 'draft') === 'final')->count() }}</strong>
        &bull; Draft: <strong id="statDraft">{{ $laporanList->filter(fn ($i) => ($i->status ?? 'draft') !== 'final')->count() }}</strong>
      </div>
    </div>

    <!-- Strip Upload & Auto-Sortir Excel di Atas Tabel -->
    <div id="excelUploadStrip" class="excel-upload-strip mb-3">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
          <div class="excel-strip-icon">
            <i class="ti ti-file-spreadsheet"></i>
          </div>
          <div>
            <div class="fw-semibold" style="font-size: 0.85rem; color: #14532D;">
              Impor Cepat dari Excel / CSV / Tempel Data (Auto-Sortir)
            </div>
            <div class="text-muted" style="font-size: 0.74rem;">
              Tarik &amp; lepas file <code>.xlsx</code> / <code>.csv</code> di sini — format kolom apa pun (termasuk rekap SPPD) otomatis disortir &amp; dikelompokkan per tim.
            </div>
          </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <input type="file" id="excelQuickFileInput" accept=".xlsx,.xlsm,.csv,.tsv,.txt,.xml,.html,.htm" class="d-none">
          <button type="button" class="btn btn-dlip btn-sm d-flex align-items-center gap-1" id="btnPickExcelFile">
            <i class="ti ti-upload"></i> Upload File Excel
          </button>
          <button type="button" class="btn btn-outline-success btn-sm d-flex align-items-center gap-1" id="btnOpenExcelPasteModal">
            <i class="ti ti-clipboard-text"></i> Tempel dari Excel
          </button>
        </div>
      </div>
    </div>

    <!-- Tabel Excel yang Lega & Mudah Dibaca -->
    <form id="mainForm" action="{{ route('form.store') }}" method="POST" enctype="multipart/form-data">
      @csrf
      <div class="table-responsive excel-wrapper">
        <table class="table table-bordered align-top mb-0" id="excelTable">
          <thead>
            <tr>
              <th class="sticky-col" style="width: 195px; min-width: 195px;">Aksi &amp; PPK</th>
              <th style="min-width: 185px;">Nomor SPD</th>
              <th style="min-width: 175px;">Nama Peserta</th>
              <th style="min-width: 150px;">Tempat Tujuan</th>
              <th style="min-width: 118px;">Tgl Mulai</th>
              <th style="min-width: 118px;">Tgl Selesai</th>
              <th style="min-width: 220px;">Maksud &amp; Tujuan</th>
              <th style="min-width: 240px;">Catatan / Isi Laporan</th>
              <th style="min-width: 135px;">Harga Kamar / Mlm</th>
              <th style="min-width: 205px;">Pilih Hotel (Invoice)</th>
              <th style="min-width: 165px;">Dokumentasi</th>
            </tr>
          </thead>

          <tbody id="excelBody">
            @foreach ($laporanList as $item)
              @php
                $isFinal = ($item->status ?? 'draft') === 'final';
                $namaJoined = implode(', ', is_array($item->nama) ? $item->nama : []);
                $dokumentasiList = is_array($item->dokumentasi) ? $item->dokumentasi : [];
                $editable = $isFinal ? 'false' : 'true';
              @endphp
              <tr data-doc-id="{{ $item->_id }}" data-status="{{ $item->status ?? 'draft' }}" class="{{ $isFinal ? 'row-final' : 'row-draft' }}">
                <td contenteditable="false" class="aksi-cell sticky-col">
                  <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="status-dot {{ $isFinal ? 'is-final' : 'is-draft' }}">
                      {{ $isFinal ? 'Final' : 'Draft' }}
                    </span>
                    <button type="button" class="btn-icon-clean text-muted btn-delete-row" title="Hapus Baris">
                      <i class="ti ti-trash"></i>
                    </button>
                  </div>

                  <div class="aksi-buttons d-flex flex-column gap-1">
                    @if ($isFinal)
                      <div class="d-flex gap-1">
                        <a href="{{ route('laporan.kertas', ['id' => $item->_id]) }}" target="_blank" class="btn btn-sm btn-dlip flex-fill py-1 px-1" style="font-size: 0.74rem;">
                          Laporan
                        </a>
                        <a href="{{ route('sppd.show', ['id' => $item->_id]) }}" target="_blank" class="btn btn-sm btn-dlip-outline flex-fill py-1 px-1" style="font-size: 0.74rem;">
                          SPPD
                        </a>
                        <a href="{{ route('invoice.show', ['id' => $item->_id]) }}" target="_blank" class="btn btn-sm btn-dlip-outline flex-fill py-1 px-1" style="font-size: 0.74rem;" title="Lihat Invoice Hotel">
                          Invoice
                        </a>
                        <button type="button" class="btn btn-sm btn-dlip-outline py-1 px-1 btn-unlock-row" title="Edit Ulang">
                          <i class="ti ti-edit"></i>
                        </button>
                      </div>
                    @else
                      <button type="button" class="btn btn-sm btn-dlip w-100 py-1 generate">
                        Generate
                      </button>
                    @endif
                  </div>

                  <div class="mt-2">
                    <select class="form-select form-select-sm row-ppk-select" title="Pejabat Pembuat Komitmen (PPK)" style="font-size: 0.74rem; padding: 2px 22px 2px 6px;">
                      @foreach ($ppkList as $ppkItem)
                        @php
                          $selectedPpkId = (string) ($item->ppk_id ?: ($defaultPpk->_id ?? ''));
                        @endphp
                        <option value="{{ (string) $ppkItem->_id }}" {{ (string) $ppkItem->_id === $selectedPpkId ? 'selected' : '' }}>
                          PPK: {{ $ppkItem->nama }}
                        </option>
                      @endforeach
                    </select>
                  </div>

                  <div class="save-status mt-1"></div>
                </td>

                <td contenteditable="{{ $editable }}" data-hint="Kosongkan = isi otomatis">{{ $item->nomor_spd ?? ($item->sppd_data['nomor_spd'] ?? '') }}</td>
                <td contenteditable="{{ $editable }}" data-hint="Pisahkan koma/Enter">{{ $namaJoined }}</td>
                <td contenteditable="{{ $editable }}" data-hint="Lokasi tujuan">{{ $item->tempat_tujuan }}</td>
                <td contenteditable="{{ $editable }}" data-hint="Klik pilih tanggal">{{ $item->tanggal_mulai }}</td>
                <td contenteditable="{{ $editable }}" data-hint="Klik pilih tanggal">{{ $item->tanggal_selesai }}</td>
                <td contenteditable="{{ $editable }}" data-hint="Judul/maksud kegiatan">{{ $item->maksud_tujuan }}</td>
                <td contenteditable="{{ $editable }}" data-hint="Catatan hasil lapangan">{{ $item->isi_laporan }}</td>
                <td contenteditable="{{ $editable }}" data-hint="650.000 (pisah koma/Enter jika tiap orang beda)">{{ $item->harga_kamar ?? '' }}</td>
                <td contenteditable="false">
                  <select class="form-select form-select-sm row-hotel-select" title="Pilih Template Hotel untuk Invoice" style="font-size: 0.76rem;">
                    <option value="" {{ empty($item->hotel_kode) ? 'selected' : '' }}>Otomatis (Sesuai Tujuan)</option>
                    @foreach ($hotelCatalog as $hSlug => $hInfo)
                      <option value="{{ $hSlug }}" data-rate="{{ number_format($hInfo['default_rate'], 0, ',', '.') }}" {{ ($item->hotel_kode ?? '') === $hSlug ? 'selected' : '' }}>
                        {{ $hInfo['nama'] }}
                      </option>
                    @endforeach
                  </select>
                </td>
                <td contenteditable="false" class="doc-cell">
                  <div class="doc-list d-flex flex-column gap-1 mb-1">
                    @foreach ($dokumentasiList as $f)
                      <div class="doc-chip d-flex align-items-center justify-content-between gap-1" data-file="{{ $f }}">
                        <a href="{{ asset('storage/dokumentasi/' . rawurlencode($f)) }}" target="_blank" class="d-flex align-items-center gap-2 text-decoration-none text-dark text-truncate" style="max-width: 118px;">
                          <img src="{{ asset('storage/dokumentasi/' . rawurlencode($f)) }}" alt="foto" class="doc-thumb" loading="lazy" decoding="async" onerror="this.style.display='none'">
                          <span class="text-truncate" style="font-size: 0.75rem;">{{ $f }}</span>
                        </a>
                        <button type="button" class="btn-icon-clean text-muted btn-remove-file" title="Hapus Foto">
                          <i class="ti ti-x"></i>
                        </button>
                      </div>
                    @endforeach
                  </div>
                  <label class="btn btn-sm btn-dlip-outline w-100 py-1 mb-0 cursor-pointer" style="font-size: 0.78rem;">
                    + Foto
                    <input type="file" name="dokumentasi[]" accept="image/*" multiple class="d-none">
                  </label>
                </td>
              </tr>
            @endforeach

            <!-- 1 baris kosong bersih untuk input / paste Excel -->
            <tr data-status="draft" class="row-draft row-empty-slot">
              <td contenteditable="false" class="aksi-cell sticky-col">
                <div class="d-flex align-items-center justify-content-between mb-2">
                  <span class="status-dot is-draft">Baru</span>
                  <button type="button" class="btn-icon-clean text-muted btn-delete-row" title="Hapus Baris">
                    <i class="ti ti-trash"></i>
                  </button>
                </div>
                <div class="aksi-buttons d-flex flex-column gap-1">
                  <button type="button" class="btn btn-sm btn-dlip w-100 py-1 generate">
                    Generate
                  </button>
                </div>
                <div class="mt-2">
                  <select class="form-select form-select-sm row-ppk-select" title="Pejabat Pembuat Komitmen (PPK)" style="font-size: 0.74rem; padding: 2px 22px 2px 6px;">
                    @foreach ($ppkList as $ppkItem)
                      <option value="{{ (string) $ppkItem->_id }}" {{ (string) $ppkItem->_id === (string) ($defaultPpk->_id ?? '') ? 'selected' : '' }}>
                        PPK: {{ $ppkItem->nama }}
                      </option>
                    @endforeach
                  </select>
                </div>
                <div class="save-status mt-1"></div>
              </td>
              <td contenteditable="true" data-hint="Kosongkan = isi otomatis"></td>
              <td contenteditable="true" data-hint="Pisahkan koma/Enter"></td>
              <td contenteditable="true" data-hint="Lokasi tujuan"></td>
              <td contenteditable="true" data-hint="Klik pilih tanggal"></td>
              <td contenteditable="true" data-hint="Klik pilih tanggal"></td>
              <td contenteditable="true" data-hint="Judul/maksud kegiatan"></td>
              <td contenteditable="true" data-hint="Catatan hasil lapangan"></td>
              <td contenteditable="true" data-hint="650.000 (pisah koma/Enter jika tiap orang beda)"></td>
              <td contenteditable="false">
                <select class="form-select form-select-sm row-hotel-select" title="Pilih Template Hotel untuk Invoice" style="font-size: 0.76rem;">
                  <option value="" selected>Otomatis (Sesuai Tujuan)</option>
                  @foreach ($hotelCatalog as $hSlug => $hInfo)
                    <option value="{{ $hSlug }}" data-rate="{{ number_format($hInfo['default_rate'], 0, ',', '.') }}">
                      {{ $hInfo['nama'] }}
                    </option>
                  @endforeach
                </select>
              </td>
              <td contenteditable="false" class="doc-cell">
                <div class="doc-list d-flex flex-column gap-1 mb-1"></div>
                <label class="btn btn-sm btn-dlip-outline w-100 py-1 mb-0 cursor-pointer" style="font-size: 0.78rem;">
                  + Foto
                  <input type="file" name="dokumentasi[]" accept="image/*" multiple class="d-none">
                </label>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </form>

    <!-- Template baris kosong -->
    <template id="rowTemplate">
      <tr data-status="draft" class="row-draft row-empty-slot">
        <td contenteditable="false" class="aksi-cell sticky-col">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="status-dot is-draft">Baru</span>
            <button type="button" class="btn-icon-clean text-muted btn-delete-row" title="Hapus Baris">
              <i class="ti ti-trash"></i>
            </button>
          </div>
          <div class="aksi-buttons d-flex flex-column gap-1">
            <button type="button" class="btn btn-sm btn-dlip w-100 py-1 generate">
              Generate
            </button>
          </div>
          <div class="mt-2">
            <select class="form-select form-select-sm row-ppk-select" title="Pejabat Pembuat Komitmen (PPK)" style="font-size: 0.74rem; padding: 2px 22px 2px 6px;">
              @foreach ($ppkList as $ppkItem)
                <option value="{{ (string) $ppkItem->_id }}" {{ (string) $ppkItem->_id === (string) ($defaultPpk->_id ?? '') ? 'selected' : '' }}>
                  PPK: {{ $ppkItem->nama }}
                </option>
              @endforeach
            </select>
          </div>
          <div class="save-status mt-1"></div>
        </td>
        <td contenteditable="true" data-hint="Kosongkan = isi otomatis"></td>
        <td contenteditable="true" data-hint="Pisahkan koma/Enter"></td>
        <td contenteditable="true" data-hint="Lokasi tujuan"></td>
        <td contenteditable="true" data-hint="Klik pilih tanggal"></td>
        <td contenteditable="true" data-hint="Klik pilih tanggal"></td>
        <td contenteditable="true" data-hint="Judul/maksud kegiatan"></td>
        <td contenteditable="true" data-hint="Catatan hasil lapangan"></td>
        <td contenteditable="true" data-hint="650.000 (pisah koma/Enter jika tiap orang beda)"></td>
        <td contenteditable="false">
          <select class="form-select form-select-sm row-hotel-select" title="Pilih Template Hotel untuk Invoice" style="font-size: 0.76rem;">
            <option value="" selected>Otomatis (Sesuai Tujuan)</option>
            @foreach ($hotelCatalog as $hSlug => $hInfo)
              <option value="{{ $hSlug }}" data-rate="{{ number_format($hInfo['default_rate'], 0, ',', '.') }}">
                {{ $hInfo['nama'] }}
              </option>
            @endforeach
          </select>
        </td>
        <td contenteditable="false" class="doc-cell">
          <div class="doc-list d-flex flex-column gap-1 mb-1"></div>
          <label class="btn btn-sm btn-dlip-outline w-100 py-1 mb-0 cursor-pointer" style="font-size: 0.78rem;">
            + Foto
            <input type="file" name="dokumentasi[]" accept="image/*" multiple class="d-none">
          </label>
        </td>
      </tr>
    </template>

  </div>
</div>

<!-- ================= MODAL FORM INPUT BARU (UNTUK PENGISIAN MUDAH & LEGA) ================= -->
<div class="modal fade" id="quickInputModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form action="{{ route('form.store') }}" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow">
      @csrf
      <div class="modal-header border-bottom">
        <div>
          <h6 class="modal-title fw-bold mb-0">Input Laporan Perjalanan Dinas Baru</h6>
          <small class="text-muted">Isi data singkat di bawah ini, laporan resmi akan disusun otomatis.</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Nomor SPD</label>
            <input type="text" name="nomor_spd" class="form-control form-control-sm" placeholder="Kosongkan agar diisi otomatis">
            <div class="form-text" style="font-size: 0.72rem;">Kosongkan agar diisi otomatis 1 nomor SPD resmi untuk seluruh anggota kelompok (<code>.../SPD/LIP.3/MM/YYYY</code>).</div>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Pejabat Pembuat Komitmen (PPK) untuk SPPD</label>
            <select name="ppk_id" class="form-select form-select-sm">
              @foreach ($ppkList as $ppkItem)
                <option value="{{ (string) $ppkItem->_id }}" {{ (string) $ppkItem->_id === (string) ($defaultPpk->_id ?? '') ? 'selected' : '' }}>
                  {{ $ppkItem->nama }} (NIP. {{ $ppkItem->nip }})
                </option>
              @endforeach
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Nama Peserta <span class="text-danger">*</span></label>
            <div class="position-relative">
              <input type="text" name="nama" id="modalNamaInput" class="form-control form-control-sm" placeholder="Ketik nama, atau pisahkan koma (,) untuk pilih lagi" autocomplete="off" required>
              <div id="modalPelaksanaSuggest" class="pelaksana-modal-suggest d-none">
                <div class="pelaksana-dd-search-wrap">
                  <input type="text" id="modalPelaksanaSearch" class="form-control form-control-sm" placeholder="Cari nama atau NIP...">
                </div>
                <div id="modalPelaksanaList" class="pelaksana-dd-list"></div>
              </div>
            </div>
            <div class="form-text" style="font-size: 0.72rem;">Klik kotak atau ketik koma (<code>,</code>) untuk mencari &amp; memilih pelaksana berikutnya.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Tempat Tujuan <span class="text-danger">*</span></label>
            <input type="text" name="tempat_tujuan" list="lokasiDatalist" class="form-control form-control-sm" placeholder="Contoh: Banjarmasin, Kalimantan Selatan" required>
            <datalist id="lokasiDatalist"></datalist>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Tanggal Mulai (Berangkat / Check-In)</label>
            <input type="date" name="tanggal_mulai" class="form-control form-control-sm">
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Tanggal Selesai (Kembali / Check-Out)</label>
            <input type="date" name="tanggal_selesai" class="form-control form-control-sm">
          </div>
          <div class="col-md-7">
            <label class="form-label small fw-semibold">Pilih Hotel (Untuk Invoice Penginapan)</label>
            <select name="hotel_kode" id="modalHotelSelect" class="form-select form-select-sm">
              <option value="auto" data-rate="">Otomatis Sesuai Lokasi Tujuan (Bisa Diganti Kapan Saja)</option>
              @foreach ($hotelCatalog as $hSlug => $hInfo)
                <option value="{{ $hSlug }}" data-rate="{{ number_format($hInfo['default_rate'], 0, ',', '.') }}">
                  {{ $hInfo['nama'] }} — {{ $hInfo['kota'] }}
                </option>
              @endforeach
            </select>
          </div>
          <div class="col-md-5">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="form-label small fw-semibold mb-0">Harga Kamar / Malam (Rp)</label>
              <button type="button" class="btn-link-sm d-none" id="btnTogglePerPersonRate">Atur beda per orang</button>
            </div>
            <div class="input-group input-group-sm">
              <span class="input-group-text bg-light">Rp</span>
              <input type="text" name="harga_kamar" id="modalHargaKamar" class="form-control form-control-sm" placeholder="650.000 (pisah koma jika beda)">
            </div>
            <div class="form-text" style="font-size: 0.71rem;">Pisahkan koma (mis. <code>850.000, 650.000</code>) jika tiap pelaksana beda tarif.</div>
          </div>
          <div class="col-12 d-none" id="perPersonRateWrap">
            <div class="p-3 rounded-3 border bg-light-subtle">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small fw-semibold text-dark"><i class="ti ti-users me-1"></i> Tarif Kamar per Pelaksana (per Malam)</span>
                <button type="button" class="btn-link-sm text-muted" id="btnClosePerPersonRate">Gunakan 1 kolom saja</button>
              </div>
              <div class="row g-2" id="perPersonRateInputs"></div>
            </div>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Maksud &amp; Tujuan Kegiatan <span class="text-danger">*</span></label>
            <input type="text" name="maksud_tujuan" class="form-control form-control-sm" placeholder="Contoh: Monitoring Optimasi Lahan Rawa (OPLAH)" required>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Catatan / Isi Laporan</label>
            <textarea name="isi_laporan" rows="4" class="form-control form-control-sm" placeholder="Tulis catatan singkat atau poin hasil lapangan (opsional, sistem akan melengkapi narasi otomatis)"></textarea>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Foto Dokumentasi (Opsional)</label>
            <input type="file" name="dokumentasi[]" accept="image/*" multiple class="form-control form-control-sm">
          </div>
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-dlip btn-sm px-4">Simpan &amp; Generate Laporan</button>
      </div>
    </form>
  </div>
</div>

<!-- ================= MODAL TAMBAH PELAKSANA CEPAT (AJAX) ================= -->
<div class="modal fade" id="quickAddPelaksanaModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form id="quickAddPelaksanaForm" class="modal-content border-0 shadow">
      <div class="modal-header border-bottom">
        <div>
          <h6 class="modal-title fw-bold mb-0">Tambah Master Pelaksana</h6>
          <small class="text-muted">NIP &amp; jabatan otomatis terisi di SPPD saat nama ini dipilih atau diketik.</small>
        </div>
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
          <input type="text" name="jabatan" class="form-control form-control-sm" placeholder="Contoh: Anggota Tim/Pelaksana">
        </div>
      </div>
      <div class="modal-footer border-top">
        <a href="{{ route('pelaksana.index') }}" class="btn btn-link btn-sm text-muted me-auto text-decoration-none">Kelola semua &rarr;</a>
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-dlip btn-sm px-3">Simpan Pelaksana</button>
      </div>
    </form>
  </div>
</div>

<!-- ================= MODAL IMPOR & AUTO-SORTIR EXCEL ================= -->
<div class="modal fade" id="excelImportModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered" style="max-width: 1220px;">
    <div class="modal-content border-0 shadow">
      <div class="modal-header border-bottom">
        <div>
          <h6 class="modal-title fw-bold mb-0"><i class="ti ti-file-spreadsheet me-1 text-success"></i> Impor &amp; Sortir Otomatis Data Excel</h6>
          <small class="text-muted">Unggah file Excel/CSV bentuk apa saja atau tempel langsung dari Excel (Ctrl+C &rarr; Ctrl+V), periksa hasil sortir, lalu masukkan ke tabel.</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-3">
        <!-- Sumber Input -->
        <div class="row g-3 align-items-end mb-3">
          <div class="col-md-5">
            <ul class="nav nav-pills nav-fill bg-light p-1 rounded" id="excelSourceTabs">
              <li class="nav-item">
                <button type="button" class="nav-link active py-1 px-2 small fw-semibold" data-src="file">
                  <i class="ti ti-upload me-1"></i> Upload File (.xlsx / .csv)
                </button>
              </li>
              <li class="nav-item">
                <button type="button" class="nav-link py-1 px-2 small fw-semibold" data-src="paste">
                  <i class="ti ti-clipboard-text me-1"></i> Tempel dari Excel
                </button>
              </li>
            </ul>
          </div>
          <div class="col-md-7 d-flex flex-wrap align-items-center justify-content-md-end gap-3">
            <div class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" id="impGroupByTrip" checked>
              <label class="form-check-label small fw-semibold" for="impGroupByTrip">
                Kelompokkan tim perjalanan yang sama (1 Nomor SPD)
              </label>
            </div>
            <div class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" id="impAutoGenerate" checked>
              <label class="form-check-label small fw-semibold" for="impAutoGenerate">
                Otomatis susun narasi (Final)
              </label>
            </div>
          </div>
        </div>

        <!-- Panel Upload File -->
        <div id="impPanelFile" class="imp-source-panel mb-3">
          <div class="d-flex flex-wrap align-items-center gap-2 p-2 rounded border bg-light-subtle">
            <input type="file" id="impModalFileInput" accept=".xlsx,.xlsm,.csv,.tsv,.txt,.xml,.html,.htm" class="form-control form-control-sm" style="max-width: 380px;">
            <div id="impSheetWrap" class="d-none align-items-center gap-1">
              <label class="small fw-semibold text-muted mb-0">Sheet:</label>
              <select id="impSheetSelect" class="form-select form-select-sm" style="width: 190px;"></select>
            </div>
            <button type="button" class="btn btn-dlip btn-sm" id="btnParseExcelFile">
              <i class="ti ti-wand me-1"></i> Analisis &amp; Sortir Ulang
            </button>
          </div>
        </div>

        <!-- Panel Tempel Teks -->
        <div id="impPanelPaste" class="imp-source-panel d-none mb-3">
          <textarea id="impPasteTextarea" rows="4" class="form-control form-control-sm font-monospace" placeholder="Blok baris data (termasuk header jika ada) di Excel lalu Ctrl+C dan tempel (Ctrl+V) di sini..."></textarea>
          <div class="d-flex justify-content-between align-items-center mt-2">
            <small class="text-muted">Mendukung tabel dengan atau tanpa header, termasuk format rekap SPPD DLIP banyak kolom.</small>
            <button type="button" class="btn btn-dlip btn-sm" id="btnParsePastedText">
              <i class="ti ti-wand me-1"></i> Proses &amp; Sortir Data
            </button>
          </div>
        </div>

        <!-- Status / Alert -->
        <div id="impAlertBox" class="alert alert-danger py-2 px-3 small d-none mb-2"></div>

        <!-- Ringkasan Deteksi Kolom -->
        <div id="impMetaBar" class="d-none mb-2 p-2 rounded border bg-light">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small">
              <strong id="impCountLabel" class="text-success">0 perjalanan siap diimpor</strong>
              <span class="text-muted" id="impSkippedLabel"></span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-1" id="impDetectedColsBadges"></div>
          </div>
        </div>

        <!-- Pratinjau Tabel Hasil Auto-Sortir -->
        <div id="impPreviewEmpty" class="text-center text-muted py-4 border rounded bg-light-subtle small">
          <i class="ti ti-table-import fs-2 d-block mb-1 text-secondary"></i>
          Belum ada data pratinjau. Unggah file Excel atau tempel baris dari Excel di atas.
        </div>

        <div id="impPreviewTableWrap" class="table-responsive border rounded d-none" style="max-height: 410px;">
          <table class="table table-sm table-bordered align-middle mb-0 imp-preview-table">
            <thead class="table-light sticky-top" style="z-index: 2;">
              <tr>
                <th class="text-center" style="width: 36px;">
                  <input type="checkbox" class="form-check-input" id="impCheckAll" checked title="Pilih semua">
                </th>
                <th style="min-width: 170px;">Nomor SPD</th>
                <th style="min-width: 190px;">Nama Peserta</th>
                <th style="min-width: 140px;">Tempat Tujuan</th>
                <th style="min-width: 105px;">Tgl Mulai</th>
                <th style="min-width: 105px;">Tgl Selesai</th>
                <th style="min-width: 220px;">Maksud &amp; Tujuan</th>
                <th style="min-width: 120px;">Harga Kamar</th>
                <th style="min-width: 170px;">Hotel (Invoice)</th>
                <th style="min-width: 165px;">PPK</th>
              </tr>
            </thead>
            <tbody id="impPreviewTbody"></tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer border-top">
        <div class="small text-muted me-auto">
          <span id="impSelectedFooterCount">0</span> baris dipilih untuk dimasukkan ke tabel.
        </div>
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Tutup</button>
        <button type="button" class="btn btn-dlip btn-sm px-3" id="btnCommitExcelImport" disabled>
          <i class="ti ti-check me-1"></i> Masukkan ke Tabel
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ================= MODAL KONFIRMASI HAPUS SEMUA DATA ================= -->
<div class="modal fade" id="confirmDeleteAllModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header border-bottom bg-danger-subtle text-danger">
        <h6 class="modal-title fw-bold mb-0"><i class="ti ti-alert-triangle me-1"></i> Konfirmasi Hapus Semua Data</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <p class="mb-2 small">
          Anda akan menghapus <strong id="deleteAllCountText">{{ $laporanList->count() }}</strong> data perjalanan dinas secara permanen, termasuk seluruh dokumen <strong>Laporan</strong>, <strong>SPPD</strong>, <strong>Invoice Hotel</strong>, serta foto dokumentasi yang tersimpan.
        </p>
        <p class="mb-0 text-danger small fw-semibold">
          Tindakan ini tidak dapat dibatalkan. Lanjutkan menghapus semua data?
        </p>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger btn-sm px-3" id="btnConfirmDeleteAll">
          <i class="ti ti-trash me-1"></i> Ya, Hapus Semua
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Floating Picker Pelaksana (muncul saat klik sel Nama Peserta atau ketik koma di tabel) -->
<div id="pelaksanaDropdown" class="pelaksana-dropdown d-none">
  <div class="pelaksana-dd-header">
    <span>Pilih dari Master Pelaksana</span>
    <button type="button" class="btn-link-sm" id="btnOpenAddFromDd">+ Tambah</button>
  </div>
  <div class="pelaksana-dd-search-wrap">
    <input type="text" id="pelaksanaDdSearch" class="form-control form-control-sm" placeholder="Cari nama atau NIP...">
  </div>
  <div id="pelaksanaDropdownList" class="pelaksana-dd-list"></div>
</div>

<!-- Toast Notifikasi -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
  <div id="liveToast" class="toast align-items-center text-bg-dark border-0 shadow" role="alert">
    <div class="d-flex">
      <div class="toast-body small" id="toastMessage">Tersimpan.</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>
  </div>
</div>

@push('css')
<style>
  .excel-wrapper {
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    max-height: 68vh;
    overflow: auto;
  }

  #excelTable thead th {
    background-color: #F8FAFC;
    color: #334155;
    font-size: 0.78rem;
    font-weight: 600;
    padding: 11px 12px;
    position: sticky;
    top: 0;
    z-index: 4;
    border-color: #E2E8F0;
    border-bottom: 2px solid #E2E8F0;
    white-space: nowrap;
  }

  #excelTable thead th.sticky-col {
    left: 0;
    z-index: 6;
    background-color: #F1F5F9;
    box-shadow: 2px 0 6px rgba(15, 23, 42, 0.04);
  }

  #excelTable tbody td {
    padding: 10px 12px;
    font-size: 0.87rem;
    border-color: #E5E7EB;
    background-color: #FFFFFF;
    color: #111827;
  }

  #excelTable tbody td.sticky-col {
    position: sticky;
    left: 0;
    z-index: 2;
    background-color: #FAFBFC;
    box-shadow: 2px 0 6px rgba(15, 23, 42, 0.04);
  }

  #excelTable tbody tr.row-final td {
    background-color: #FFFFFF;
  }

  td[contenteditable="true"] {
    cursor: text;
    white-space: pre-wrap;
    min-height: 44px;
    outline: none;
    caret-color: #14532D;
  }

  td[contenteditable="true"]:hover {
    background-color: #F8FAFC !important;
  }

  /* Sel aktif dibuat jelas: latar hijau muda + bingkai hijau tebal + kursor ketik hijau gelap */
  td[contenteditable="true"]:focus {
    background-color: #ECFDF5 !important;
    box-shadow: inset 0 0 0 2px #16A34A;
    caret-color: #14532D;
  }

  #excelTable select.row-hotel-select:focus,
  #excelTable select.row-ppk-select:focus {
    border-color: #16A34A;
    box-shadow: 0 0 0 2px rgba(22, 163, 74, 0.35);
  }

  /* Petunjuk isi kolom selalu tampil selama sel masih kosong */
  td[contenteditable="true"]:empty::before {
    content: attr(data-hint);
    color: #A3ACB9;
    font-size: 0.76rem;
    font-style: italic;
    pointer-events: none;
  }

  /* Kolom tanggal: ikon kalender & klik untuk memilih */
  #excelTable tbody td:nth-child(5)[contenteditable="true"],
  #excelTable tbody td:nth-child(6)[contenteditable="true"] {
    cursor: pointer;
    padding-right: 28px;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='none' stroke='%2316A34A' stroke-width='2' stroke-linecap='round' stroke-linejoin='round' viewBox='0 0 24 24'%3E%3Crect x='3' y='5' width='18' height='16' rx='2'/%3E%3Cpath d='M16 3v4M8 3v4M3 11h18'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 8px top 12px;
  }

  .nav-help {
    font-size: 0.74rem;
    color: #64748B;
  }

  .nav-help kbd {
    background: #F1F5F9;
    color: #334155;
    border: 1px solid #CBD5E1;
    border-radius: 4px;
    padding: 0 5px;
    font-size: 0.7rem;
    box-shadow: none;
  }

  td.selected {
    background-color: #ECFDF5 !important;
    box-shadow: inset 0 0 0 1px #14532D;
  }

  .status-dot {
    font-size: 0.72rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 5px;
  }

  .status-dot::before {
    content: "";
    width: 7px;
    height: 7px;
    border-radius: 50%;
    display: inline-block;
  }

  .status-dot.is-final { color: #15803D; }
  .status-dot.is-final::before { background-color: #16A34A; }

  .status-dot.is-draft { color: #B45309; }
  .status-dot.is-draft::before { background-color: #D9A41F; }

  .btn-icon-clean {
    background: transparent;
    border: none;
    padding: 0 2px;
    line-height: 1;
    cursor: pointer;
    font-size: 0.95rem;
  }
  .btn-icon-clean:hover {
    color: #DC2626 !important;
  }

  .save-status {
    min-height: 14px;
    font-size: 0.7rem;
  }

  tr.row-saved td {
    background-color: #ECF7F0 !important;
  }

  .doc-chip {
    background: #F6F8F7;
    border: 1px solid #E2E8E4;
    border-radius: 6px;
    padding: 3px 6px;
  }

  .doc-thumb {
    width: 22px;
    height: 22px;
    object-fit: cover;
    border-radius: 4px;
    flex-shrink: 0;
  }

  .cursor-pointer {
    cursor: pointer;
  }

  /* Floating Picker Master Pelaksana pada sel Nama Peserta */
  .pelaksana-dropdown {
    position: fixed;
    z-index: 1060;
    width: 290px;
    background: #FFFFFF;
    border: 1px solid #D1D5DB;
    border-radius: 10px;
    box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14);
    overflow: hidden;
  }

  .pelaksana-dd-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 7px 11px;
    background: #F8FAFC;
    border-bottom: 1px solid #E5E7EB;
    font-size: 0.72rem;
    font-weight: 600;
    color: #475569;
  }

  .btn-link-sm {
    background: none;
    border: none;
    padding: 0;
    font-size: 0.72rem;
    font-weight: 600;
    color: #14532D;
    cursor: pointer;
  }

  .pelaksana-dd-list {
    max-height: 210px;
    overflow-y: auto;
  }

  .pelaksana-dd-search-wrap {
    padding: 7px 9px;
    background: #FFFFFF;
    border-bottom: 1px solid #E5E7EB;
  }

  .pelaksana-modal-suggest {
    position: absolute;
    left: 0;
    right: 0;
    top: calc(100% + 4px);
    z-index: 1070;
    background: #FFFFFF;
    border: 1px solid #D1D5DB;
    border-radius: 9px;
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.14);
    overflow: hidden;
  }

  .pelaksana-dd-item {
    padding: 7px 11px;
    cursor: pointer;
    border-bottom: 1px solid #F1F5F9;
    font-size: 0.82rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
  }

  .pelaksana-dd-item:hover {
    background: #F0FDF4;
  }

  .pelaksana-dd-item.is-picked {
    background: #F8FAFC;
  }

  .pelaksana-dd-check {
    color: #15803D;
    font-weight: 700;
    font-size: 0.85rem;
    flex-shrink: 0;
  }

  .pelaksana-dd-nip {
    font-size: 0.71rem;
    color: #6B7280;
  }

  .excel-upload-strip {
    background: linear-gradient(90deg, #F0FDF4 0%, #F8FAFC 100%);
    border: 1.5px dashed #86EFAC;
    border-radius: 10px;
    padding: 10px 14px;
    transition: border-color 0.15s ease, background-color 0.15s ease;
  }

  .excel-upload-strip.is-dragover {
    border-color: #15803D;
    background: #DCFCE7;
  }

  .excel-strip-icon {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: #14532D;
    color: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    flex-shrink: 0;
  }

  .imp-preview-table th {
    font-size: 0.74rem;
    white-space: nowrap;
  }

  .imp-preview-table td {
    font-size: 0.78rem;
    padding: 4px 6px;
  }

  .imp-preview-table input.form-control-sm,
  .imp-preview-table select.form-select-sm {
    font-size: 0.76rem;
    padding: 3px 6px;
  }

  #excelSourceTabs .nav-link {
    color: #475569;
  }

  #excelSourceTabs .nav-link.active {
    background: #14532D;
    color: #FFFFFF;
  }
</style>
@endpush

@push('js')
<script>
const AUTOSAVE_URL         = "{{ route('laporan.autosave') }}";
const AUTOSAVE_FILE_URL    = "{{ route('laporan.autosaveFile') }}";
const KERTAS_URL_TEMPLATE  = "{{ route('laporan.kertas', ['id' => '__ID__']) }}";
const PDF_URL_TEMPLATE     = "{{ route('laporan.kertas.pdf', ['id' => '__ID__']) }}";
const SPPD_URL_TEMPLATE    = "{{ route('sppd.show', ['id' => '__ID__']) }}";
const SPPD_PDF_TEMPLATE    = "{{ route('sppd.pdf', ['id' => '__ID__']) }}";
const INVOICE_URL_TEMPLATE = "{{ route('invoice.show', ['id' => '__ID__']) }}";
const INVOICE_QUICK_TMPL   = "{{ route('invoice.quickUpdate', ['id' => '__ID__']) }}";
const UPDATE_PPK_TEMPLATE  = "{{ route('sppd.updatePpk', ['id' => '__ID__']) }}";
const PELAKSANA_STORE_URL  = "{{ route('pelaksana.store') }}";

@php
    $masterPelaksanaArr = $pelaksanaList->map(function ($p) {
        return [
            'id'   => (string) $p->_id,
            'nama' => $p->nama,
            'nip'  => $p->nip,
        ];
    })->values()->all();
@endphp
let MASTER_PELAKSANA = @json($masterPelaksanaArr);
const LOKASI_OPTIONS = @json($lokasiList->pluck('lokasi')->values()->all());
let lokasiDatalistPopulated = false;
document.getElementById('quickInputModal')?.addEventListener('show.bs.modal', function () {
    if (lokasiDatalistPopulated) return;
    const dl = document.getElementById('lokasiDatalist');
    if (dl && Array.isArray(LOKASI_OPTIONS)) {
        const frag = document.createDocumentFragment();
        LOKASI_OPTIONS.forEach(loc => {
            const opt = document.createElement('option');
            opt.value = loc;
            frag.appendChild(opt);
        });
        dl.appendChild(frag);
        lokasiDatalistPopulated = true;
    }
});
const UNLOCK_URL_TEMPLATE  = "{{ route('laporan.unlock', ['id' => '__ID__']) }}";
const DELETE_URL_TEMPLATE  = "{{ route('laporan.destroy', ['id' => '__ID__']) }}";
const DELETE_ALL_URL       = "{{ route('laporan.destroyAll') }}";
const DELFILE_URL_TEMPLATE = "{{ route('laporan.deleteFile', ['id' => '__ID__']) }}";

const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content
    || document.querySelector('#mainForm input[name="_token"]')?.value || '';

function showToast(msg) {
    const toastEl = document.getElementById('liveToast');
    document.getElementById('toastMessage').textContent = msg;
    bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 2400 }).show();
}

function updateStats() {
    const rows = [...document.querySelectorAll('#excelBody tr')].filter(r => r.dataset.docId);
    const total = rows.length;
    const finalCount = rows.filter(r => r.dataset.status === 'final').length;
    document.getElementById('statTotal').textContent = total;
    document.getElementById('statFinal').textContent = finalCount;
    document.getElementById('statDraft').textContent = total - finalCount;
}

/* ================= SELEKSI RANGE EXCEL ================= */
let isSelecting = false;
let startCell = null;
let selectedCells = new Set();

function clearSelection() {
    selectedCells.forEach(c => c.classList.remove('selected'));
    selectedCells.clear();
}

function selectRange(start, end) {
    clearSelection();
    const tbody = document.getElementById('excelBody');
    const minR = Math.min(start.parentElement.rowIndex, end.parentElement.rowIndex);
    const maxR = Math.max(start.parentElement.rowIndex, end.parentElement.rowIndex);
    const minC = Math.min(start.cellIndex, end.cellIndex);
    const maxC = Math.max(start.cellIndex, end.cellIndex);

    for (let r = minR; r <= maxR; r++) {
        const row = tbody.rows[r - 1];
        if (!row) continue;
        for (let c = minC; c <= maxC; c++) {
            const cell = row.cells[c];
            if (cell && cell.isContentEditable) {
                cell.classList.add('selected');
                selectedCells.add(cell);
            }
        }
    }
}

document.addEventListener('mousedown', e => {
    if (e.target.tagName === 'TD' && e.target.isContentEditable) {
        isSelecting = true;
        startCell = e.target;
        clearSelection();
    } else if (!e.target.closest('#excelTable')) {
        clearSelection();
    }
});

document.addEventListener('mouseover', e => {
    if (isSelecting && e.target.tagName === 'TD' && e.target.isContentEditable && e.target !== startCell) {
        selectRange(startCell, e.target);
    }
});

document.addEventListener('mouseup', () => { isSelecting = false; });

document.addEventListener('keydown', e => {
    if ((e.key === 'Delete' || e.key === 'Backspace') && selectedCells.size > 1) {
        e.preventDefault();
        const touched = new Set();
        selectedCells.forEach(c => {
            c.innerText = '';
            touched.add(c.closest('tr'));
        });
        touched.forEach(r => scheduleAutosave(r));
        clearSelection();
    }
});

/* ================= PASTE EXCEL + AUTOSAVE ================= */
document.addEventListener('paste', e => {
    const active = document.activeElement;
    if (!active || active.tagName !== 'TD' || !active.isContentEditable) return;

    const text = e.clipboardData.getData('text');
    if (!text.includes('\t') && !text.includes('\n')) return;

    e.preventDefault();

    const rows = text.replace(/\r\n/g, '\n').split('\n').filter(r => r.trim() !== '');
    const tbody = document.getElementById('excelBody');
    let startRow = active.parentElement.rowIndex - 1;
    let startCol = active.cellIndex;
    const affected = new Set();

    rows.forEach((rowText, r) => {
        const cols = rowText.split('\t');
        if (!tbody.rows[startRow + r]) addNewRow();
        const targetRow = tbody.rows[startRow + r];
        cols.forEach((val, c) => {
            const cell = targetRow?.cells[startCol + c];
            if (cell && cell.isContentEditable) cell.innerText = val.trim();
        });
        if (targetRow) affected.add(targetRow);
    });

    const lastRow = tbody.rows[tbody.rows.length - 1];
    if (lastRow && !isRowEmpty(lastRow)) addNewRow();

    affected.forEach(r => autosaveRow(r, r.dataset.status || 'draft'));
    showToast(`${affected.size} baris ditempel dari Excel & disimpan.`);
});

function addNewRow() {
    const tbody = document.getElementById('excelBody');
    const newRow = document.getElementById('rowTemplate').content.firstElementChild.cloneNode(true);
    tbody.appendChild(newRow);
    return newRow;
}

document.getElementById('addRow').addEventListener('click', () => {
    const row = addNewRow();
    row.cells[1]?.focus();
});

/* ================= AUTOSAVE ================= */
const AUTOSAVE_DEBOUNCE_MS = 800;
const rowTimers = new WeakMap();

function setStatus(row, text, cls = 'text-muted') {
    const el = row.querySelector('.save-status');
    if (!el) return;
    el.textContent = text;
    el.className = 'save-status mt-1 ' + cls;
}

function isRowEmpty(row) {
    const cells = row.querySelectorAll('td[contenteditable]');
    return [...cells].every(td => td.innerText.trim() === '');
}

const DEGREE_REGEX = /^(S\.[A-Za-z.]+|M\.[A-Za-z.]+|A\.Md\.?[A-Za-z.]*|Ph\.?D\.?|ST|MT|SH|SE|SP|MM|MH|MP|MSi|MSc|SPt|SPi|SKom|SPsi|SSos|SKM|SSTP|SIP|MA|MBA|ME|MPd|Drs\.?|Dra\.?|Ir\.?|Ak\.?|CA|CPA|B\.?Sc\.?|M\.?Eng\.?|M\.?Agr\.?|Apt\.?|Ns\.?)$/i;

function splitNamaSmart(text) {
    const lines = (text || '').split(/\r?\n|;/);
    const out = [];
    for (const line of lines) {
        const trimmed = line.trim();
        if (!trimmed) continue;
        const parts = trimmed.split(',').map(s => s.trim()).filter(Boolean);
        let cur = '';
        for (const p of parts) {
            if (cur && DEGREE_REGEX.test(p)) {
                cur += ', ' + p;
            } else {
                if (cur) out.push(cur);
                cur = p;
            }
        }
        if (cur) out.push(cur);
    }
    return [...new Set(out)];
}

function collectRowPayload(row) {
    const cells = row.querySelectorAll('td');
    const namaList = splitNamaSmart(cells[2].innerText || '');

    const ppkSelect = row.querySelector('.row-ppk-select');
    const hotelSelect = row.querySelector('.row-hotel-select');

    return {
        id: row.dataset.docId || '',
        ppk_id: ppkSelect ? ppkSelect.value : '',
        nomor_spd: cells[1].innerText.trim(),
        nama: namaList,
        tempat_tujuan: cells[3].innerText.trim(),
        tanggal_mulai: cells[4].innerText.trim(),
        tanggal_selesai: cells[5].innerText.trim(),
        maksud_tujuan: cells[6].innerText.trim(),
        isi_laporan: cells[7].innerText.trim(),
        harga_kamar: cells[8] ? cells[8].innerText.trim() : '',
        hotel_kode: hotelSelect ? hotelSelect.value : '',
    };
}

function renderRowFinalState(row, docId) {
    row.dataset.docId = docId;
    row.dataset.status = 'final';
    row.classList.remove('row-draft', 'row-empty-slot');
    row.classList.add('row-final');

    for (let i = 1; i <= 8; i++) row.cells[i]?.setAttribute('contenteditable', 'false');

    const dot = row.querySelector('.status-dot');
    if (dot) {
        dot.className = 'status-dot is-final';
        dot.textContent = 'Final';
    }

    const kertasUrl  = KERTAS_URL_TEMPLATE.replace('__ID__', docId);
    const sppdUrl    = SPPD_URL_TEMPLATE.replace('__ID__', docId);
    const invoiceUrl = INVOICE_URL_TEMPLATE.replace('__ID__', docId);

    const actions = row.querySelector('.aksi-buttons');
    if (actions) {
        actions.innerHTML = `
            <div class="d-flex gap-1">
                <a href="${kertasUrl}" target="_blank" class="btn btn-sm btn-dlip flex-fill py-1 px-1" style="font-size: 0.74rem;">Laporan</a>
                <a href="${sppdUrl}" target="_blank" class="btn btn-sm btn-dlip-outline flex-fill py-1 px-1" style="font-size: 0.74rem;">SPPD</a>
                <a href="${invoiceUrl}" target="_blank" class="btn btn-sm btn-dlip-outline flex-fill py-1 px-1" style="font-size: 0.74rem;" title="Lihat Invoice Hotel">Invoice</a>
                <button type="button" class="btn btn-sm btn-dlip-outline py-1 px-1 btn-unlock-row" title="Edit Ulang"><i class="ti ti-edit"></i></button>
            </div>
        `;
    }
    updateStats();
}

function renderRowDraftState(row) {
    row.dataset.status = 'draft';
    row.classList.remove('row-final');
    row.classList.add('row-draft');

    for (let i = 1; i <= 8; i++) row.cells[i]?.setAttribute('contenteditable', 'true');

    const dot = row.querySelector('.status-dot');
    if (dot) {
        dot.className = 'status-dot is-draft';
        dot.textContent = 'Draft';
    }

    const actions = row.querySelector('.aksi-buttons');
    if (actions) {
        actions.innerHTML = `<button type="button" class="btn btn-sm btn-dlip w-100 py-1 generate">Generate</button>`;
    }
    updateStats();
}

async function autosaveRow(row, status = 'draft') {
    if (isRowEmpty(row)) return null;

    setStatus(row, status === 'final' ? 'Menyusun...' : 'Menyimpan...', 'text-muted');
    const payload = collectRowPayload(row);
    payload.status = status;

    try {
        const res = await fetch(AUTOSAVE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
            },
            body: JSON.stringify(payload),
        });

        if (!res.ok) {
            setStatus(row, 'Gagal simpan', 'text-danger');
            return null;
        }

        const json = await res.json();
        if (json && json.id) {
            row.dataset.docId = json.id;
            row.classList.remove('row-empty-slot');
            if (json.nomor_spd && row.cells[1] && row.cells[1].innerText.trim() === '') {
                row.cells[1].innerText = json.nomor_spd;
            }
            const dot = row.querySelector('.status-dot');
            if (dot && dot.textContent === 'Baru') dot.textContent = 'Draft';

            setStatus(row, status === 'final' ? 'Selesai' : 'Tersimpan', 'text-success');
            row.classList.add('row-saved');
            setTimeout(() => row.classList.remove('row-saved'), 450);
            updateStats();
            return json;
        }
        return null;
    } catch (err) {
        console.error(err);
        setStatus(row, 'Koneksi gagal', 'text-danger');
        return null;
    }
}

function scheduleAutosave(row) {
    clearTimeout(rowTimers.get(row));
    rowTimers.set(row, setTimeout(() => autosaveRow(row, row.dataset.status || 'draft'), AUTOSAVE_DEBOUNCE_MS));
}

document.getElementById('excelBody').addEventListener('input', e => {
    if (e.target.tagName === 'TD' && e.target.isContentEditable) {
        scheduleAutosave(e.target.closest('tr'));
    }
});

document.getElementById('excelBody').addEventListener('focusout', e => {
    if (e.target.tagName === 'TD' && e.target.isContentEditable) {
        const row = e.target.closest('tr');
        clearTimeout(rowTimers.get(row));
        autosaveRow(row, row.dataset.status || 'draft');
    }
});

/* ================= GANTI PPK & HOTEL PER BARIS (AUTOSAVE LANGSUNG) ================= */
document.getElementById('excelBody').addEventListener('change', async e => {
    if (e.target.matches('.row-hotel-select')) {
        const row = e.target.closest('tr');
        const rateCell = row?.cells[8];
        const opt = e.target.selectedOptions[0];
        if (rateCell && rateCell.isContentEditable && rateCell.innerText.trim() === '' && opt?.dataset.rate) {
            rateCell.innerText = opt.dataset.rate;
        }

        const docId = row?.dataset.docId;
        if (!docId) {
            if (!isRowEmpty(row)) scheduleAutosave(row);
            return;
        }

        setStatus(row, 'Menyimpan Hotel...', 'text-muted');
        try {
            const payload = { hotel_kode: e.target.value };
            if (rateCell && rateCell.innerText.trim() !== '') {
                payload.harga_kamar = rateCell.innerText.trim();
            }
            const res = await fetch(INVOICE_QUICK_TMPL.replace('__ID__', docId), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify(payload),
            });
            setStatus(row, res.ok ? 'Hotel diperbarui' : 'Gagal ubah Hotel', res.ok ? 'text-success' : 'text-danger');
        } catch (err) {
            setStatus(row, 'Gagal ubah Hotel', 'text-danger');
        }
        return;
    }

    if (e.target.matches('.row-ppk-select')) {
        const row = e.target.closest('tr');
        const docId = row?.dataset.docId;
        if (!docId) return;

        setStatus(row, 'Menyimpan PPK...', 'text-muted');
        try {
            const res = await fetch(UPDATE_PPK_TEMPLATE.replace('__ID__', docId), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify({ ppk_id: e.target.value }),
            });
            setStatus(row, res.ok ? 'PPK diperbarui' : 'Gagal ubah PPK', res.ok ? 'text-success' : 'text-danger');
        } catch (err) {
            setStatus(row, 'Gagal ubah PPK', 'text-danger');
        }
        return;
    }

    if (!e.target.matches('input[type="file"]')) return;
    const row = e.target.closest('tr');
    if (!row || e.target.files.length === 0) return;

    setStatus(row, 'Mengunggah...', 'text-muted');
    const fd = new FormData();
    fd.append('_token', CSRF_TOKEN);
    fd.append('id', row.dataset.docId || '');
    [...e.target.files].forEach(f => fd.append('dokumentasi[]', f));

    try {
        const res = await fetch(AUTOSAVE_FILE_URL, {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: fd,
        });
        const json = await res.json();
        if (json && json.id) {
            row.dataset.docId = json.id;
            const listEl = row.querySelector('.doc-list');
            (json.uploaded || []).forEach(fileObj => {
                const chip = document.createElement('div');
                chip.className = 'doc-chip d-flex align-items-center justify-content-between gap-1';
                chip.dataset.file = fileObj.name;
                chip.innerHTML = `
                    <a href="${fileObj.url}" target="_blank" class="d-flex align-items-center gap-2 text-decoration-none text-dark text-truncate" style="max-width: 118px;">
                        <img src="${fileObj.url}" alt="foto" class="doc-thumb">
                        <span class="text-truncate" style="font-size: 0.75rem;">${fileObj.name}</span>
                    </a>
                    <button type="button" class="btn-icon-clean text-muted btn-remove-file" title="Hapus Foto"><i class="ti ti-x"></i></button>
                `;
                listEl.appendChild(chip);
            });
            setStatus(row, 'Foto tersimpan', 'text-success');
            updateStats();
        } else {
            setStatus(row, 'Gagal unggah', 'text-danger');
        }
    } catch (err) {
        setStatus(row, 'Gagal unggah', 'text-danger');
    } finally {
        e.target.value = '';
    }
});

/* ================= AKSI KLIK ================= */
document.addEventListener('click', async e => {
    const genBtn = e.target.closest('.generate');
    if (genBtn) {
        const row = genBtn.closest('tr');
        const payload = collectRowPayload(row);
        if (payload.nama.length === 0) {
            showToast('Isi minimal 1 Nama Peserta terlebih dahulu.');
            row.cells[2]?.focus();
            return;
        }
        if (!payload.tempat_tujuan) {
            showToast('Isi Tempat Tujuan terlebih dahulu.');
            row.cells[3]?.focus();
            return;
        }

        genBtn.disabled = true;
        genBtn.textContent = 'Menyusun...';
        clearTimeout(rowTimers.get(row));
        const res = await autosaveRow(row, 'final');

        if (!res || !res.id) {
            genBtn.disabled = false;
            genBtn.textContent = 'Generate';
            showToast('Gagal menyimpan data.');
            return;
        }

        renderRowFinalState(row, res.id);
        const tbody = document.getElementById('excelBody');
        if (!isRowEmpty(tbody.rows[tbody.rows.length - 1])) addNewRow();
        window.location.href = res.kertas_url;
        return;
    }

    const unlockBtn = e.target.closest('.btn-unlock-row');
    if (unlockBtn) {
        const row = unlockBtn.closest('tr');
        const docId = row.dataset.docId;
        if (!docId) return;
        const res = await fetch(UNLOCK_URL_TEMPLATE.replace('__ID__', docId), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        });
        if (res.ok) {
            renderRowDraftState(row);
            showToast('Baris dibuka untuk diedit kembali.');
        }
        return;
    }

    const delBtn = e.target.closest('.btn-delete-row');
    if (delBtn) {
        const row = delBtn.closest('tr');
        const docId = row.dataset.docId;
        const tbody = document.getElementById('excelBody');
        if (!docId) {
            if (tbody.rows.length > 1) row.remove();
            return;
        }
        if (!confirm('Hapus data laporan ini?')) return;
        const res = await fetch(DELETE_URL_TEMPLATE.replace('__ID__', docId), {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        });
        if (res.ok) {
            row.remove();
            if (tbody.rows.length === 0) addNewRow();
            updateStats();
            showToast('Laporan dihapus.');
        }
        return;
    }

    const remFileBtn = e.target.closest('.btn-remove-file');
    if (remFileBtn) {
        const chip = remFileBtn.closest('.doc-chip');
        const row = remFileBtn.closest('tr');
        const docId = row.dataset.docId;
        const fileName = chip.dataset.file;
        if (!docId || !fileName) return;
        const res = await fetch(DELFILE_URL_TEMPLATE.replace('__ID__', docId), {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ file: fileName }),
        });
        if (res.ok) {
            chip.remove();
            showToast('Foto dihapus.');
        }
    }
});

/* ================= BATCH GENERATE ================= */
document.getElementById('btnBatchGenerate').addEventListener('click', async () => {
    const btn = document.getElementById('btnBatchGenerate');
    const draftRows = [...document.querySelectorAll('#excelBody tr[data-status="draft"]')].filter(r => !isRowEmpty(r));

    if (draftRows.length === 0) {
        showToast('Tidak ada baris draft yang terisi.');
        return;
    }

    btn.disabled = true;
    btn.textContent = 'Memproses...';

    let count = 0;
    for (const row of draftRows) {
        const payload = collectRowPayload(row);
        if (payload.nama.length === 0 || !payload.tempat_tujuan) continue;
        const res = await autosaveRow(row, 'final');
        if (res && res.id) {
            renderRowFinalState(row, res.id);
            count++;
        }
    }

    btn.disabled = false;
    btn.textContent = 'Generate Semua Draft';
    showToast(count > 0 ? `${count} laporan selesai di-generate.` : 'Pastikan Nama Peserta dan Tempat Tujuan sudah diisi.');
});

/* ================= SEARCH & FILTER ================= */
function applyFilters() {
    const q = (document.getElementById('searchInput').value || '').toLowerCase().trim();
    const status = document.getElementById('statusFilter').value;

    document.querySelectorAll('#excelBody tr').forEach(row => {
        if (!row.dataset.docId && isRowEmpty(row)) {
            row.style.display = '';
            return;
        }
        const matchStatus = status === 'all' || (row.dataset.status || 'draft') === status;
        const matchQuery = q === '' || row.innerText.toLowerCase().includes(q);
        row.style.display = (matchStatus && matchQuery) ? '' : 'none';
    });
}

document.getElementById('searchInput').addEventListener('input', applyFilters);
document.getElementById('statusFilter').addEventListener('change', applyFilters);

/* ================= PICKER MASTER PELAKSANA (SEARCHABLE + TRIGGER KOMA) ================= */
function placeCaretAtEnd(el) {
    el.focus();
    if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
        const len = el.value.length;
        el.setSelectionRange(len, len);
        return;
    }
    const range = document.createRange();
    range.selectNodeContents(el);
    range.collapse(false);
    const sel = window.getSelection();
    sel.removeAllRanges();
    sel.addRange(range);
}

function appendNamaSmart(currentText, namaDipilih) {
    // Jika teks diakhiri ketikan pencarian parsial setelah koma/enter terakhir, ganti token parsial tsb
    const trailingComma = /[,;\n]\s*$/.test(currentText || '');
    const list = splitNamaSmart(currentText);

    if (!trailingComma && list.length > 0) {
        const last = list[list.length - 1];
        const isExactMaster = MASTER_PELAKSANA.some(p => p.nama.toLowerCase() === last.toLowerCase());
        if (!isExactMaster && namaDipilih.toLowerCase().includes(last.toLowerCase())) {
            list.pop();
        }
    }

    if (!list.some(n => n.toLowerCase() === namaDipilih.toLowerCase())) {
        list.push(namaDipilih);
    }
    return list.join(', ');
}

function buildPelaksanaItemsHtml(filterText, selectedNames) {
    const q = (filterText || '').toLowerCase().trim();
    const pickedSet = new Set(selectedNames.map(n => n.toLowerCase()));

    const filtered = MASTER_PELAKSANA.filter(p =>
        !q || p.nama.toLowerCase().includes(q) || (p.nip || '').toLowerCase().includes(q)
    );

    if (filtered.length === 0) {
        return `<div class="p-3 text-center text-muted" style="font-size:0.78rem;">Tidak ditemukan. Tetap bisa ketik manual atau klik <strong>+ Tambah</strong>.</div>`;
    }

    return filtered.map(p => {
        const picked = pickedSet.has(p.nama.toLowerCase());
        return `
            <div class="pelaksana-dd-item ${picked ? 'is-picked' : ''}" data-nama="${p.nama.replace(/"/g, '&quot;')}">
                <div>
                    <div class="fw-semibold text-dark">${p.nama}</div>
                    <div class="pelaksana-dd-nip">NIP. ${p.nip || '-'}</div>
                </div>
                ${picked ? '<span class="pelaksana-dd-check">✓</span>' : ''}
            </div>
        `;
    }).join('');
}

// 1. Searchable Picker di Modal "+ Input Baru" (muncul saat klik atau ketik koma ",")
const modalNamaInput   = document.getElementById('modalNamaInput');
const modalSuggestBox  = document.getElementById('modalPelaksanaSuggest');
const modalSearchInput = document.getElementById('modalPelaksanaSearch');
const modalSuggestList = document.getElementById('modalPelaksanaList');

function openModalSuggest(query = '') {
    if (!modalSuggestBox) return;
    const selected = splitNamaSmart(modalNamaInput.value);
    modalSuggestList.innerHTML = buildPelaksanaItemsHtml(query, selected);
    modalSuggestBox.classList.remove('d-none');
}

modalNamaInput?.addEventListener('focus', () => {
    modalSearchInput.value = '';
    openModalSuggest('');
});

modalNamaInput?.addEventListener('input', () => {
    const val = modalNamaInput.value || '';
    if (/[,;]\s*$/.test(val)) {
        // User baru mengetik koma -> langsung munculkan daftar penuh siap pilih orang berikutnya!
        modalSearchInput.value = '';
        openModalSuggest('');
        return;
    }
    const lastSeg = val.split(/,|;/).pop()?.trim() || '';
    openModalSuggest(lastSeg);
});

modalSearchInput?.addEventListener('input', () => {
    openModalSuggest(modalSearchInput.value);
});

modalSuggestList?.addEventListener('mousedown', e => {
    const item = e.target.closest('.pelaksana-dd-item');
    if (!item) return;
    e.preventDefault();
    modalNamaInput.value = appendNamaSmart(modalNamaInput.value, item.dataset.nama);
    modalSearchInput.value = '';
    openModalSuggest('');
    placeCaretAtEnd(modalNamaInput);
});

document.addEventListener('mousedown', e => {
    if (modalSuggestBox && !e.target.closest('#modalPelaksanaSuggest') && e.target !== modalNamaInput) {
        modalSuggestBox.classList.add('d-none');
    }
});

// 2. Floating Picker Searchable pada sel Nama Peserta (kolom ke-2) di Tabel Excel
const pelaksanaDd       = document.getElementById('pelaksanaDropdown');
const pelaksanaDdSearch = document.getElementById('pelaksanaDdSearch');
const pelaksanaDdList   = document.getElementById('pelaksanaDropdownList');
let activeNamaCell      = null;

function renderPelaksanaDropdown(filterText = '') {
    const selected = activeNamaCell ? splitNamaSmart(activeNamaCell.innerText || '') : [];
    pelaksanaDdList.innerHTML = buildPelaksanaItemsHtml(filterText, selected);
}

function positionPelaksanaDropdown(cell) {
    const rect = cell.getBoundingClientRect();
    const ddHeight = 290;
    const topPos = (rect.bottom + ddHeight > window.innerHeight)
        ? Math.max(12, rect.top - ddHeight - 4)
        : rect.bottom + 4;
    pelaksanaDd.style.left = Math.min(Math.max(12, rect.left), window.innerWidth - 310) + 'px';
    pelaksanaDd.style.top  = topPos + 'px';
}

function showPelaksanaDropdown(cell, filterText = '') {
    if (!cell || !cell.isContentEditable) return;
    activeNamaCell = cell;
    positionPelaksanaDropdown(cell);
    renderPelaksanaDropdown(filterText);
    pelaksanaDd.classList.remove('d-none');
}

function hidePelaksanaDropdown() {
    pelaksanaDd.classList.add('d-none');
    if (pelaksanaDdSearch) pelaksanaDdSearch.value = '';
    activeNamaCell = null;
}

document.getElementById('excelBody').addEventListener('focusin', e => {
    const td = e.target;
    if (td.tagName === 'TD' && td.isContentEditable && td.cellIndex === 2) {
        if (pelaksanaDdSearch) pelaksanaDdSearch.value = '';
        showPelaksanaDropdown(td, '');
    } else if (!e.target.closest('#pelaksanaDropdown')) {
        hidePelaksanaDropdown();
    }
});

// Saat mengetik di sel Nama Peserta:
// - Jika baru mengetik koma (",") atau Enter -> langsung tampilkan lagi daftar penuh pelaksana!
// - Jika mengetik huruf -> langsung saring nama di dropdown!
document.getElementById('excelBody').addEventListener('input', e => {
    const td = e.target;
    if (td.tagName === 'TD' && td.isContentEditable && td.cellIndex === 2) {
        const val = td.innerText || '';
        if (/[,;\n]\s*$/.test(val)) {
            if (pelaksanaDdSearch) pelaksanaDdSearch.value = '';
            showPelaksanaDropdown(td, '');
            return;
        }
        const parts = val.split(/,|;|\n/);
        const lastToken = (parts[parts.length - 1] || '').trim();
        showPelaksanaDropdown(td, lastToken);
    }
});

// Search langsung di dalam kotak pencarian dropdown (tidak menutup dropdown!)
pelaksanaDdSearch?.addEventListener('input', () => {
    renderPelaksanaDropdown(pelaksanaDdSearch.value);
});

pelaksanaDdSearch?.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        hidePelaksanaDropdown();
    } else if (e.key === 'Enter') {
        e.preventDefault();
        const firstItem = pelaksanaDdList.querySelector('.pelaksana-dd-item');
        if (firstItem) firstItem.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
    }
});

pelaksanaDdList.addEventListener('mousedown', e => {
    const item = e.target.closest('.pelaksana-dd-item');
    if (!item || !activeNamaCell) return;
    e.preventDefault();

    const namaDipilih = item.dataset.nama;
    activeNamaCell.innerText = appendNamaSmart(activeNamaCell.innerText || '', namaDipilih);

    const row = activeNamaCell.closest('tr');
    autosaveRow(row, row.dataset.status || 'draft');

    // Reset search & tetap buka dropdown (atau user tinggal ketik "," untuk cari lagi)
    if (pelaksanaDdSearch) pelaksanaDdSearch.value = '';
    positionPelaksanaDropdown(activeNamaCell);
    renderPelaksanaDropdown('');
    placeCaretAtEnd(activeNamaCell);
});

document.addEventListener('mousedown', e => {
    if (!e.target.closest('#pelaksanaDropdown') && !(e.target.tagName === 'TD' && e.target.cellIndex === 2)) {
        hidePelaksanaDropdown();
    }
});

document.getElementById('btnOpenAddFromDd')?.addEventListener('mousedown', e => {
    e.preventDefault();
    hidePelaksanaDropdown();
    bootstrap.Modal.getOrCreateInstance(document.getElementById('quickAddPelaksanaModal')).show();
});

// Auto-isi referensi harga kamar & dukungan tarif berbeda per orang di Modal "+ Input Baru"
const modalHotelSelect     = document.getElementById('modalHotelSelect');
const modalHargaKamar      = document.getElementById('modalHargaKamar');
const btnTogglePerPerson   = document.getElementById('btnTogglePerPersonRate');
const btnClosePerPerson    = document.getElementById('btnClosePerPersonRate');
const perPersonRateWrap    = document.getElementById('perPersonRateWrap');
const perPersonRateInputs  = document.getElementById('perPersonRateInputs');

function parseModalRatesList(str) {
    if (!str) return [];
    return str.split(/[;\n\/]+|,\s+/).map(s => s.trim()).filter(Boolean);
}

function syncModalPerPersonUI() {
    if (!modalNamaInput || !btnTogglePerPerson) return;
    const names = splitNamaSmart(modalNamaInput.value || '');
    if (names.length > 1) {
        btnTogglePerPerson.classList.remove('d-none');
    } else {
        btnTogglePerPerson.classList.add('d-none');
        perPersonRateWrap?.classList.add('d-none');
    }
    if (perPersonRateWrap && !perPersonRateWrap.classList.contains('d-none')) {
        renderPerPersonInputs(names);
    }
}

function renderPerPersonInputs(names) {
    if (!perPersonRateInputs) return;
    const currentRates = parseModalRatesList(modalHargaKamar?.value || '');
    const defaultRate = currentRates[0] || modalHotelSelect?.selectedOptions[0]?.dataset.rate || '650.000';

    perPersonRateInputs.innerHTML = names.map((nm, idx) => {
        const val = currentRates[idx] || currentRates[currentRates.length - 1] || defaultRate;
        const safeNm = nm.replace(/"/g, '&quot;');
        return `
            <div class="col-md-6">
                <label class="form-label mb-1 text-truncate d-block" style="font-size: 0.75rem;" title="${safeNm}">
                    ${idx + 1}. ${nm}
                </label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white">Rp</span>
                    <input type="text" class="form-control form-control-sm js-modal-person-rate" data-idx="${idx}" value="${val}" placeholder="Contoh: 650.000">
                </div>
            </div>
        `;
    }).join('');
}

perPersonRateInputs?.addEventListener('input', e => {
    if (!e.target.matches('.js-modal-person-rate')) return;
    const vals = [...perPersonRateInputs.querySelectorAll('.js-modal-person-rate')]
        .map(el => el.value.trim() || '0');
    if (modalHargaKamar) {
        modalHargaKamar.value = vals.join(', ');
        modalHargaKamar.dataset.manual = '1';
    }
});

btnTogglePerPerson?.addEventListener('click', () => {
    const names = splitNamaSmart(modalNamaInput?.value || '');
    if (names.length < 2) return;
    perPersonRateWrap.classList.remove('d-none');
    renderPerPersonInputs(names);
});

btnClosePerPerson?.addEventListener('click', () => {
    perPersonRateWrap?.classList.add('d-none');
});

modalNamaInput?.addEventListener('input', syncModalPerPersonUI);
modalSuggestList?.addEventListener('mousedown', () => setTimeout(syncModalPerPersonUI, 30));

modalHargaKamar?.addEventListener('input', () => {
    modalHargaKamar.dataset.manual = modalHargaKamar.value.trim() !== '' ? '1' : '';
});
modalHotelSelect?.addEventListener('change', () => {
    const rate = modalHotelSelect.selectedOptions[0]?.dataset.rate || '';
    if (modalHargaKamar && !modalHargaKamar.dataset.manual && rate) {
        modalHargaKamar.value = rate;
    }
    if (perPersonRateWrap && !perPersonRateWrap.classList.contains('d-none')) {
        renderPerPersonInputs(splitNamaSmart(modalNamaInput?.value || ''));
    }
});

// 3. Submit Tambah Pelaksana Cepat (AJAX) — langsung masuk master tanpa reload!
document.getElementById('quickAddPelaksanaForm')?.addEventListener('submit', async function (e) {
    e.preventDefault();
    const fd = new FormData(this);
    const payload = Object.fromEntries(fd.entries());

    try {
        const res = await fetch(PELAKSANA_STORE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
            },
            body: JSON.stringify(payload),
        });
        const json = await res.json();
        if (res.ok && json.pelaksana) {
            MASTER_PELAKSANA.push(json.pelaksana);
            MASTER_PELAKSANA.sort((a, b) => a.nama.localeCompare(b.nama));
            this.reset();
            bootstrap.Modal.getInstance(document.getElementById('quickAddPelaksanaModal'))?.hide();
            showToast(`Pelaksana "${json.pelaksana.nama}" disimpan ke master.`);
        } else {
            showToast('Gagal menyimpan pelaksana. Pastikan nama sudah diisi.');
        }
    } catch (err) {
        console.error(err);
        showToast('Gagal menghubungi server.');
    }
});

/* ================= NAVIGASI KEYBOARD ALA EXCEL (PANAH & TAB) ================= */
const NAV_MIN_COL = 1;
const NAV_MAX_COL = 9;   // 1..8 = sel teks, 9 = dropdown Pilih Hotel
const DATE_COLS   = [4, 5];

function isNavigableCell(cell) {
    if (!cell || cell.cellIndex < NAV_MIN_COL || cell.cellIndex > NAV_MAX_COL) return false;
    if (cell.isContentEditable) return true;
    return !!cell.querySelector('select.row-hotel-select');
}

function visibleRows() {
    return [...document.getElementById('excelBody').rows].filter(r => r.style.display !== 'none');
}

function placeCaretAtStart(el) {
    el.focus();
    const range = document.createRange();
    range.selectNodeContents(el);
    range.collapse(true);
    const sel = window.getSelection();
    sel.removeAllRanges();
    sel.addRange(range);
}

function focusNavCell(cell, caretAtStart = false) {
    if (!cell) return;
    if (cell.isContentEditable) {
        caretAtStart ? placeCaretAtStart(cell) : placeCaretAtEnd(cell);
    } else {
        cell.querySelector('select')?.focus();
    }
    cell.scrollIntoView({ block: 'nearest', inline: 'nearest' });
}

function caretInfo(el) {
    const sel = window.getSelection();
    if (!sel.rangeCount) return { atStart: true, atEnd: true, collapsed: true };
    const r = sel.getRangeAt(0);
    if (!el.contains(r.startContainer)) return { atStart: true, atEnd: true, collapsed: true };

    const pre = document.createRange();
    pre.selectNodeContents(el);
    pre.setEnd(r.startContainer, r.startOffset);

    const post = document.createRange();
    post.selectNodeContents(el);
    post.setStart(r.endContainer, r.endOffset);

    return {
        atStart: pre.toString().length === 0,
        atEnd: post.toString().length === 0,
        collapsed: r.collapsed,
    };
}

function findHorizontalCell(cell, dir) {
    const list = visibleRows().flatMap(r => [...r.cells].filter(isNavigableCell));
    const idx = list.indexOf(cell);
    return idx === -1 ? null : (list[idx + dir] || null);
}

function findVerticalCell(cell, dir) {
    const rows = visibleRows();
    let rIdx = rows.indexOf(cell.parentElement) + dir;
    while (rIdx >= 0 && rIdx < rows.length) {
        const target = rows[rIdx].cells[cell.cellIndex];
        if (isNavigableCell(target)) return target;
        rIdx += dir;
    }
    return null;
}

document.getElementById('excelBody').addEventListener('keydown', e => {
    const cell = e.target.closest('td');
    if (!cell || !isNavigableCell(cell)) return;

    const isSelect = e.target.tagName === 'SELECT';
    const hasMod = e.ctrlKey || e.metaKey || e.altKey || e.shiftKey;

    // Buka kalender dari keyboard pada kolom tanggal
    if (!isSelect && DATE_COLS.includes(cell.cellIndex) && (e.key === 'Enter' || (e.altKey && e.key === 'ArrowDown'))) {
        e.preventDefault();
        openCellDatePicker(cell);
        return;
    }

    let target = null;
    let caretAtStart = false;

    if (e.key === 'Tab') {
        target = findHorizontalCell(cell, e.shiftKey ? -1 : 1);
        caretAtStart = !e.shiftKey;
    } else if (!hasMod && e.key === 'ArrowRight') {
        if (!isSelect) {
            const ci = caretInfo(cell);
            if (!(ci.atEnd && ci.collapsed)) return;
        }
        target = findHorizontalCell(cell, 1);
        caretAtStart = false;
    } else if (!hasMod && e.key === 'ArrowLeft') {
        if (!isSelect) {
            const ci = caretInfo(cell);
            if (!(ci.atStart && ci.collapsed)) return;
        }
        target = findHorizontalCell(cell, -1);
        caretAtStart = true;
    } else if (!hasMod && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) {
        const dir = e.key === 'ArrowUp' ? -1 : 1;
        // Sel berisi beberapa baris: pindah baris tabel hanya jika kursor sudah di awal/akhir teks
        if (!isSelect && (cell.innerText || '').trim().includes('\n')) {
            const ci = caretInfo(cell);
            if (dir === -1 && !ci.atStart) return;
            if (dir === 1 && !ci.atEnd) return;
        }
        target = findVerticalCell(cell, dir);
    } else if (e.key === 'Escape') {
        e.target.blur();
        return;
    }

    if (target) {
        e.preventDefault();
        focusNavCell(target, caretAtStart);
    } else if (['ArrowUp', 'ArrowDown'].includes(e.key) && isSelect) {
        // Cegah dropdown hotel berganti pilihan tanpa sengaja saat menekan panah atas/bawah
        e.preventDefault();
    }
});

// Bersihkan sisa <br> agar petunjuk kolom kosong tetap tampil
function normalizeEmptyCell(td) {
    if (td && td.isContentEditable && td.textContent.trim() === '' && td.innerHTML !== '') {
        td.innerHTML = '';
    }
}
document.getElementById('excelBody').addEventListener('input', e => {
    if (e.target.tagName === 'TD') normalizeEmptyCell(e.target);
});
document.getElementById('excelBody').addEventListener('focusout', e => {
    if (e.target.tagName === 'TD') normalizeEmptyCell(e.target);
});

/* ================= KALENDER KLIK UNTUK KOLOM TANGGAL ================= */
const cellDatePicker = document.createElement('input');
cellDatePicker.type = 'date';
cellDatePicker.tabIndex = -1;
cellDatePicker.setAttribute('aria-hidden', 'true');
cellDatePicker.style.cssText = 'position:fixed;opacity:0;pointer-events:none;z-index:1065;border:0;padding:0;margin:0;';
document.body.appendChild(cellDatePicker);
let activeDateCell = null;

function pad2(v) { return String(v).padStart(2, '0'); }

function cellTextToIso(text) {
    const t = (text || '').trim();
    let m;
    if ((m = t.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/))) return `${m[1]}-${pad2(m[2])}-${pad2(m[3])}`;
    if ((m = t.match(/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/))) return `${m[3]}-${pad2(m[2])}-${pad2(m[1])}`;
    return '';
}

function resetDatePickerStyle() {
    cellDatePicker.style.opacity = '0';
    cellDatePicker.style.pointerEvents = 'none';
}

function openCellDatePicker(cell) {
    if (!cell || !cell.isContentEditable) return;
    activeDateCell = cell;
    const row = cell.closest('tr');
    const rect = cell.getBoundingClientRect();
    Object.assign(cellDatePicker.style, {
        left: rect.left + 'px',
        top: rect.top + 'px',
        width: rect.width + 'px',
        height: rect.height + 'px',
    });

    const mulaiIso = cellTextToIso(row.cells[4]?.innerText);
    let value = cellTextToIso(cell.innerText);
    cellDatePicker.min = '';
    if (cell.cellIndex === 5) {
        // Tgl Selesai: tidak boleh sebelum Tgl Mulai, dan default ke Tgl Mulai bila masih kosong
        if (mulaiIso) cellDatePicker.min = mulaiIso;
        if (!value && mulaiIso) value = mulaiIso;
    }
    cellDatePicker.value = value;

    try {
        if (typeof cellDatePicker.showPicker !== 'function') throw new Error('no showPicker');
        cellDatePicker.showPicker();
    } catch (err) {
        cellDatePicker.style.opacity = '1';
        cellDatePicker.style.pointerEvents = 'auto';
        cellDatePicker.focus();
    }
}

document.getElementById('excelBody').addEventListener('click', e => {
    const td = e.target.closest('td');
    if (td && td.isContentEditable && DATE_COLS.includes(td.cellIndex)) {
        openCellDatePicker(td);
    }
});

cellDatePicker.addEventListener('change', () => {
    const cell = activeDateCell;
    resetDatePickerStyle();
    if (!cell || !cellDatePicker.value) return;

    const [y, m, d] = cellDatePicker.value.split('-');
    cell.innerText = `${d}-${m}-${y}`;

    const row = cell.closest('tr');
    // Jika Tgl Selesai jadi lebih awal dari Tgl Mulai, samakan otomatis
    if (cell.cellIndex === 4) {
        const selesaiIso = cellTextToIso(row.cells[5]?.innerText);
        if (selesaiIso && selesaiIso < cellDatePicker.value) {
            row.cells[5].innerText = `${d}-${m}-${y}`;
        }
    }

    clearTimeout(rowTimers.get(row));
    autosaveRow(row, row.dataset.status || 'draft');

    // Lanjut ke kolom berikutnya agar pengisian cepat
    const next = findHorizontalCell(cell, 1);
    if (next) focusNavCell(next, true);
    activeDateCell = null;
});

cellDatePicker.addEventListener('blur', resetDatePickerStyle);

// ===================== IMPOR & AUTO-SORTIR EXCEL =====================
const EXCEL_PREVIEW_URL = "{{ route('laporan.import.preview') }}";
const EXCEL_COMMIT_URL  = "{{ route('laporan.import.commit') }}";

@php
    $importPpkOptions = $ppkList->map(fn ($p) => ['id' => (string) $p->_id, 'nama' => $p->nama])->values()->all();
    $importHotelOptions = collect($hotelCatalog)->map(fn ($h, $k) => ['kode' => $k, 'nama' => $h['nama'], 'kota' => $h['kota'] ?? ''])->values()->all();
@endphp
const IMPORT_PPK_OPTIONS = @json($importPpkOptions);
const IMPORT_HOTEL_OPTIONS = @json($importHotelOptions);

const excelUploadStrip      = document.getElementById('excelUploadStrip');
const excelQuickFileInput   = document.getElementById('excelQuickFileInput');
const btnPickExcelFile      = document.getElementById('btnPickExcelFile');
const btnOpenExcelPasteModal= document.getElementById('btnOpenExcelPasteModal');
const excelImportModalEl    = document.getElementById('excelImportModal');
const excelImportModal      = excelImportModalEl ? new bootstrap.Modal(excelImportModalEl) : null;

const impModalFileInput     = document.getElementById('impModalFileInput');
const impSheetWrap          = document.getElementById('impSheetWrap');
const impSheetSelect        = document.getElementById('impSheetSelect');
const impPasteTextarea      = document.getElementById('impPasteTextarea');
const impGroupByTrip        = document.getElementById('impGroupByTrip');
const impAutoGenerate       = document.getElementById('impAutoGenerate');
const btnParseExcelFile     = document.getElementById('btnParseExcelFile');
const btnParsePastedText    = document.getElementById('btnParsePastedText');
const impAlertBox           = document.getElementById('impAlertBox');
const impMetaBar            = document.getElementById('impMetaBar');
const impCountLabel         = document.getElementById('impCountLabel');
const impSkippedLabel       = document.getElementById('impSkippedLabel');
const impDetectedColsBadges = document.getElementById('impDetectedColsBadges');
const impPreviewEmpty       = document.getElementById('impPreviewEmpty');
const impPreviewTableWrap   = document.getElementById('impPreviewTableWrap');
const impPreviewTbody       = document.getElementById('impPreviewTbody');
const impCheckAll           = document.getElementById('impCheckAll');
const impSelectedFooterCount= document.getElementById('impSelectedFooterCount');
const btnCommitExcelImport  = document.getElementById('btnCommitExcelImport');

let impCurrentSource = 'file';
let impCurrentFile   = null;
let impPreviewItems  = [];

function setImportSourceTab(src) {
    impCurrentSource = src;
    document.querySelectorAll('#excelSourceTabs .nav-link').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.src === src);
    });
    document.getElementById('impPanelFile')?.classList.toggle('d-none', src !== 'file');
    document.getElementById('impPanelPaste')?.classList.toggle('d-none', src !== 'paste');
}

document.querySelectorAll('#excelSourceTabs .nav-link').forEach(btn => {
    btn.addEventListener('click', () => setImportSourceTab(btn.dataset.src));
});

function showImportError(msg) {
    impAlertBox.textContent = msg;
    impAlertBox.classList.remove('d-none');
}

function hideImportError() {
    impAlertBox.classList.add('d-none');
    impAlertBox.textContent = '';
}

function updateSelectedImportCount() {
    const selected = impPreviewItems.filter(it => it.selected).length;
    impSelectedFooterCount.textContent = selected;
    btnCommitExcelImport.disabled = selected === 0;
    if (impCheckAll) {
        impCheckAll.checked = impPreviewItems.length > 0 && selected === impPreviewItems.length;
    }
}

function escapeHtmlAttr(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function renderImportPreview(data) {
    hideImportError();
    impPreviewItems = Array.isArray(data.items) ? data.items : [];

    // Multi-sheet selector
    if (Array.isArray(data.sheets) && data.sheets.length > 1) {
        impSheetSelect.innerHTML = data.sheets.map(s =>
            `<option value="${s.index}" ${Number(s.index) === Number(data.active_sheet) ? 'selected' : ''}>${escapeHtmlAttr(s.name)}</option>`
        ).join('');
        impSheetWrap.classList.remove('d-none');
        impSheetWrap.classList.add('d-flex');
    } else {
        impSheetWrap.classList.add('d-none');
        impSheetWrap.classList.remove('d-flex');
    }

    // Detected columns badges
    const cols = data.detected_columns || {};
    impDetectedColsBadges.innerHTML = Object.values(cols).map(c =>
        `<span class="badge bg-white text-dark border fw-normal">${escapeHtmlAttr(c.label)}: <strong>${escapeHtmlAttr(c.header)}</strong></span>`
    ).join('');

    impCountLabel.textContent = `${impPreviewItems.length} perjalanan siap diimpor`;
    impSkippedLabel.textContent = data.skipped_rows > 0
        ? ` (${data.skipped_rows} baris kosong/header berulang dilewati otomatis)`
        : '';

    impMetaBar.classList.remove('d-none');
    impPreviewEmpty.classList.add('d-none');
    impPreviewTableWrap.classList.remove('d-none');

    impPreviewTbody.innerHTML = impPreviewItems.map((item, idx) => {
        const hotelOpts = IMPORT_HOTEL_OPTIONS.map(h =>
            `<option value="${escapeHtmlAttr(h.kode)}" ${h.kode === item.hotel_kode ? 'selected' : ''}>${escapeHtmlAttr(h.nama)}</option>`
        ).join('');
        const ppkOpts = IMPORT_PPK_OPTIONS.map(p =>
            `<option value="${escapeHtmlAttr(p.id)}" ${p.id === item.ppk_id ? 'selected' : ''}>${escapeHtmlAttr(p.nama)}</option>`
        ).join('');
        const teamBadge = item.member_count > 1
            ? `<span class="badge bg-success-subtle text-success border border-success-subtle ms-1">${item.member_count} org</span>`
            : '';

        return `
          <tr data-imp-idx="${idx}">
            <td class="text-center">
              <input type="checkbox" class="form-check-input imp-row-check" ${item.selected ? 'checked' : ''}>
            </td>
            <td><input type="text" class="form-control form-control-sm imp-field" data-field="nomor_spd" value="${escapeHtmlAttr(item.nomor_spd)}"></td>
            <td>
              <div class="d-flex align-items-center gap-1">
                <input type="text" class="form-control form-control-sm imp-field" data-field="nama_pelaksana" value="${escapeHtmlAttr(item.nama_pelaksana)}">
                ${teamBadge}
              </div>
            </td>
            <td><input type="text" class="form-control form-control-sm imp-field" data-field="tempat_tujuan" value="${escapeHtmlAttr(item.tempat_tujuan)}"></td>
            <td><input type="text" class="form-control form-control-sm imp-field" data-field="tgl_mulai" value="${escapeHtmlAttr(item.tgl_mulai)}"></td>
            <td><input type="text" class="form-control form-control-sm imp-field" data-field="tgl_selesai" value="${escapeHtmlAttr(item.tgl_selesai)}"></td>
            <td><input type="text" class="form-control form-control-sm imp-field" data-field="maksud_kegiatan" value="${escapeHtmlAttr(item.maksud_kegiatan)}"></td>
            <td><input type="text" class="form-control form-control-sm imp-field text-end" data-field="harga_kamar" value="${escapeHtmlAttr(item.harga_kamar)}"></td>
            <td><select class="form-select form-select-sm imp-field" data-field="hotel_kode">${hotelOpts}</select></td>
            <td><select class="form-select form-select-sm imp-field" data-field="ppk_id">${ppkOpts}</select></td>
          </tr>
        `;
    }).join('');

    updateSelectedImportCount();
}

async function runExcelPreview({ file = null, rawText = null, sheetIndex = null } = {}) {
    hideImportError();
    const fd = new FormData();
    fd.append('group_by_trip', impGroupByTrip.checked ? '1' : '0');
    if (sheetIndex !== null) {
        fd.append('sheet_index', String(sheetIndex));
    }
    if (file) {
        fd.append('file', file);
    } else if (rawText !== null) {
        fd.append('raw_text', rawText);
    }

    const activeBtn = impCurrentSource === 'file' ? btnParseExcelFile : btnParsePastedText;
    const origHtml = activeBtn.innerHTML;
    activeBtn.disabled = true;
    activeBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Membaca...';

    try {
        const res = await fetch(EXCEL_PREVIEW_URL, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'Accept': 'application/json',
            },
            body: fd,
        });
        const json = await res.json();
        if (!res.ok || !json.ok) {
            showImportError(json.message || 'Gagal memproses data Excel.');
            impPreviewTableWrap.classList.add('d-none');
            impMetaBar.classList.add('d-none');
            impPreviewEmpty.classList.remove('d-none');
            impPreviewItems = [];
            updateSelectedImportCount();
            return;
        }
        renderImportPreview(json);
    } catch (err) {
        showImportError('Terjadi kesalahan jaringan saat membaca Excel.');
    } finally {
        activeBtn.disabled = false;
        activeBtn.innerHTML = origHtml;
    }
}

function handleChosenExcelFile(file) {
    if (!file) return;
    impCurrentFile = file;
    setImportSourceTab('file');
    if (excelImportModal) excelImportModal.show();
    runExcelPreview({ file });
}

btnPickExcelFile?.addEventListener('click', () => excelQuickFileInput?.click());
excelQuickFileInput?.addEventListener('change', () => {
    const f = excelQuickFileInput.files?.[0];
    if (f) {
        handleChosenExcelFile(f);
        excelQuickFileInput.value = '';
    }
});

impModalFileInput?.addEventListener('change', () => {
    const f = impModalFileInput.files?.[0];
    if (f) {
        impCurrentFile = f;
        runExcelPreview({ file: f });
    }
});

btnOpenExcelPasteModal?.addEventListener('click', () => {
    setImportSourceTab('paste');
    if (excelImportModal) excelImportModal.show();
    setTimeout(() => impPasteTextarea?.focus(), 200);
});

// Drag & Drop pada strip di atas tabel
if (excelUploadStrip) {
    ['dragenter', 'dragover'].forEach(evt => {
        excelUploadStrip.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            excelUploadStrip.classList.add('is-dragover');
        });
    });
    ['dragleave', 'drop'].forEach(evt => {
        excelUploadStrip.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            excelUploadStrip.classList.remove('is-dragover');
        });
    });
    excelUploadStrip.addEventListener('drop', (e) => {
        const f = e.dataTransfer?.files?.[0];
        if (f) handleChosenExcelFile(f);
    });
}

btnParseExcelFile?.addEventListener('click', () => {
    const f = impModalFileInput?.files?.[0] || impCurrentFile;
    if (!f) {
        showImportError('Pilih file .xlsx atau .csv terlebih dahulu.');
        return;
    }
    const sIdx = !impSheetWrap.classList.contains('d-none') ? impSheetSelect.value : null;
    runExcelPreview({ file: f, sheetIndex: sIdx });
});

impSheetSelect?.addEventListener('change', () => {
    const f = impModalFileInput?.files?.[0] || impCurrentFile;
    if (f) runExcelPreview({ file: f, sheetIndex: impSheetSelect.value });
});

btnParsePastedText?.addEventListener('click', () => {
    runExcelPreview({ rawText: impPasteTextarea.value });
});

impGroupByTrip?.addEventListener('change', () => {
    if (impCurrentSource === 'file' && impCurrentFile) {
        const sIdx = !impSheetWrap.classList.contains('d-none') ? impSheetSelect.value : null;
        runExcelPreview({ file: impCurrentFile, sheetIndex: sIdx });
    } else if (impCurrentSource === 'paste' && impPasteTextarea.value.trim() !== '') {
        runExcelPreview({ rawText: impPasteTextarea.value });
    }
});

impPreviewTbody?.addEventListener('change', (e) => {
    const tr = e.target.closest('tr[data-imp-idx]');
    if (!tr) return;
    const idx = Number(tr.dataset.impIdx);
    const item = impPreviewItems[idx];
    if (!item) return;

    if (e.target.classList.contains('imp-row-check')) {
        item.selected = e.target.checked;
        updateSelectedImportCount();
    } else if (e.target.classList.contains('imp-field')) {
        const field = e.target.dataset.field;
        item[field] = e.target.value;
    }
});

impPreviewTbody?.addEventListener('input', (e) => {
    if (!e.target.classList.contains('imp-field')) return;
    const tr = e.target.closest('tr[data-imp-idx]');
    if (!tr) return;
    const idx = Number(tr.dataset.impIdx);
    if (impPreviewItems[idx]) {
        impPreviewItems[idx][e.target.dataset.field] = e.target.value;
    }
});

impCheckAll?.addEventListener('change', () => {
    const checked = impCheckAll.checked;
    impPreviewItems.forEach(it => { it.selected = checked; });
    impPreviewTbody.querySelectorAll('.imp-row-check').forEach(cb => { cb.checked = checked; });
    updateSelectedImportCount();
});

btnCommitExcelImport?.addEventListener('click', async () => {
    const chosen = impPreviewItems.filter(it => it.selected && String(it.nama_pelaksana || '').trim() !== '');
    if (chosen.length === 0) {
        showImportError('Pilih minimal 1 baris dengan Nama Peserta yang terisi.');
        return;
    }

    hideImportError();
    const origHtml = btnCommitExcelImport.innerHTML;
    btnCommitExcelImport.disabled = true;
    btnCommitExcelImport.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Mengimpor...';

    try {
        const res = await fetch(EXCEL_COMMIT_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                items: chosen,
                auto_generate: impAutoGenerate.checked,
            }),
        });
        const json = await res.json();
        if (!res.ok || !json.ok) {
            showImportError(json.message || 'Gagal memasukkan data ke tabel.');
            btnCommitExcelImport.disabled = false;
            btnCommitExcelImport.innerHTML = origHtml;
            return;
        }

        if (excelImportModal) excelImportModal.hide();
        try {
            showToast(json.message || `${json.count} data berhasil diimpor!`);
        } catch (_) {}
        window.location.reload();
    } catch (err) {
        showImportError('Terjadi kesalahan saat menyimpan data impor.');
        btnCommitExcelImport.disabled = false;
        btnCommitExcelImport.innerHTML = origHtml;
    }
});

// ===================== HAPUS SEMUA DATA LAPORAN =====================
const confirmDeleteAllModalEl = document.getElementById('confirmDeleteAllModal');
const deleteAllCountTextEl    = document.getElementById('deleteAllCountText');
const btnConfirmDeleteAll     = document.getElementById('btnConfirmDeleteAll');

confirmDeleteAllModalEl?.addEventListener('show.bs.modal', () => {
    const totalNow = Number(document.getElementById('statTotal')?.textContent || 0);
    if (deleteAllCountTextEl) {
        deleteAllCountTextEl.textContent = String(totalNow);
    }
    if (btnConfirmDeleteAll) {
        btnConfirmDeleteAll.disabled = totalNow <= 0;
    }
});

btnConfirmDeleteAll?.addEventListener('click', async () => {
    const origHtml = btnConfirmDeleteAll.innerHTML;
    btnConfirmDeleteAll.disabled = true;
    btnConfirmDeleteAll.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menghapus...';

    try {
        const res = await fetch(DELETE_ALL_URL, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'Accept': 'application/json',
            },
        });
        const json = await res.json();
        if (!res.ok || !json.ok) {
            showToast(json.message || 'Gagal menghapus semua data.');
            btnConfirmDeleteAll.disabled = false;
            btnConfirmDeleteAll.innerHTML = origHtml;
            return;
        }
        bootstrap.Modal.getInstance(confirmDeleteAllModalEl)?.hide();
        showToast(json.message || 'Semua data laporan berhasil dihapus.');
        window.location.reload();
    } catch (err) {
        showToast('Terjadi kesalahan jaringan saat menghapus data.');
        btnConfirmDeleteAll.disabled = false;
        btnConfirmDeleteAll.innerHTML = origHtml;
    }
});
</script>
@endpush
@endsection
