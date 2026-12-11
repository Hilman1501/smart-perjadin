@extends('layouts.partials.main')

@section('title', 'SPPD — ' . ($sppd['maksud_tujuan'] ?? 'Perjalanan Dinas'))
@section('page_heading', 'Pratinjau Surat Perjalanan Dinas (SPPD)')

@section('content')
@php
    $docId = $sppd['laporan_id'];
    $ppk   = $sppd['ppk'];
@endphp

<!-- ================= TOOLBAR SPPD ================= -->
<div class="card mb-4 no-print">
  <div class="card-body py-2 px-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('sppd.index') }}" class="btn btn-sm btn-dlip-outline">
          <i class="ti ti-arrow-left"></i> Daftar SPPD
        </a>
        <a href="{{ route('laporan.kertas', ['id' => $docId]) }}" class="btn btn-sm btn-dlip-outline">
          <i class="ti ti-file-text"></i> Lihat Laporan
        </a>
        <a href="{{ route('invoice.show', ['id' => $docId]) }}" class="btn btn-sm btn-dlip-outline">
          <i class="ti ti-receipt"></i> Invoice Hotel
        </a>

        <!-- Dropdown Pilih PPK Langsung -->
        <form action="{{ route('sppd.updatePpk', ['id' => $docId]) }}" method="POST" class="d-inline-flex align-items-center gap-2 ms-md-2">
          @csrf
          <label class="small fw-semibold text-muted mb-0 text-nowrap">PPK:</label>
          <select name="ppk_id" class="form-select form-select-sm" style="min-width: 215px;" onchange="this.form.submit()">
            @foreach ($ppkList as $itemPpk)
              <option value="{{ (string) $itemPpk->_id }}" {{ (string) $itemPpk->_id === $ppk['id'] ? 'selected' : '' }}>
                {{ $itemPpk->nama }}
              </option>
            @endforeach
          </select>
        </form>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <button type="button" class="btn btn-sm btn-dlip-outline" data-bs-toggle="modal" data-bs-target="#addPpkModal">
          <i class="ti ti-user-plus"></i> + PPK
        </button>
        <button type="button" class="btn btn-sm btn-dlip-outline" data-bs-toggle="modal" data-bs-target="#editSppdModal">
          <i class="ti ti-edit"></i> Edit Detail SPPD
        </button>
        <button type="button" onclick="window.print()" class="btn btn-sm btn-dlip">
          <i class="ti ti-printer"></i> Cetak SPPD
        </button>
        <a href="{{ route('sppd.pdf', ['id' => $docId]) }}" class="btn btn-sm btn-outline-danger">
          <i class="ti ti-file-type-pdf"></i> Unduh PDF SPPD
        </a>
      </div>
    </div>
  </div>
</div>

<!-- ================= KERTAS SPPD A4 (DEPAN & BELAKANG UNTUK SETIAP PELAKSANA) ================= -->
<div class="sppd-viewer">
  <div class="sppd-stack">
    @foreach ($sppd['pelaksana'] as $pIdx => $pegawai)
      @if (count($sppd['pelaksana']) > 1)
        <div class="sppd-person-banner no-print">
          <span><strong>Pelaksana {{ $pIdx + 1 }} dari {{ count($sppd['pelaksana']) }}:</strong> {{ $pegawai['nama'] }}</span>
          <a href="{{ route('sppd.pdf', ['id' => $docId, 'pegawai' => $pegawai['index']]) }}" class="btn btn-sm btn-dlip-outline py-0 px-2">
            Unduh PDF {{ $pegawai['nama'] }} saja
          </a>
        </div>
      @endif

      <!-- ==================== HALAMAN DEPAN SPD (NOMOR 1 - 10) ==================== -->
      <div class="sppd-page">
        <div class="spd-kop">
          <div>KEMENTERIAN PERTANIAN</div>
          <div>DIREKTORAT JENDERAL LAHAN DAN IRIGASI PERTANIAN</div>
          <div>{{ mb_strtoupper($ppk['jabatan'], 'UTF-8') }}</div>
        </div>

        <table class="spd-header-meta">
          <tr>
            <td style="width: 62%;"></td>
            <td style="width: 14%;">Lembar</td>
            <td style="width: 2%;">:</td>
            <td style="width: 22%;">{{ $sppd['lembar_ke'] }}</td>
          </tr>
          <tr>
            <td></td>
            <td>Kode Nomor</td>
            <td>:</td>
            <td>{{ $sppd['kode_nomor'] }}</td>
          </tr>
          <tr>
            <td></td>
            <td>Nomor</td>
            <td>:</td>
            <td>{{ $pegawai['nomor_spd'] ?? $sppd['nomor_spd'] }}</td>
          </tr>
        </table>

        <div class="spd-title">SURAT PERJALANAN DINAS (SPD)</div>

        <table class="spd-table">
          <tr>
            <td class="col-no">1.</td>
            <td class="col-label">Pejabat Pembuat Komitmen</td>
            <td class="col-val" colspan="2">
              <strong>{{ $ppk['nama'] }} / NIP. {{ $ppk['nip'] }}</strong>
            </td>
          </tr>
          <tr>
            <td class="col-no">2.</td>
            <td class="col-label">Nama/NIP Pegawai yang melaksanakan Perjalanan Dinas</td>
            <td class="col-val" colspan="2">
              {{ $pegawai['nama'] }} / NIP. {{ $pegawai['nip'] }}
            </td>
          </tr>
          <tr>
            <td class="col-no">3.</td>
            <td class="col-label">
              <div>a. Pangkat dan golongan</div>
              <div>b. Jabatan/Instansi</div>
              <div>c. Tingkat biaya perjalanan dinas</div>
            </td>
            <td class="col-val" colspan="2">
              <div>a. {{ $pegawai['pangkat_golongan'] }}</div>
              <div>b. {{ $pegawai['jabatan_instansi'] }}</div>
              <div>c. {{ $pegawai['tingkat_biaya'] }}</div>
            </td>
          </tr>
          <tr>
            <td class="col-no">4.</td>
            <td class="col-label">Maksud perjalanan dinas</td>
            <td class="col-val" colspan="2">{{ $sppd['maksud_tujuan'] }}</td>
          </tr>
          <tr>
            <td class="col-no">5.</td>
            <td class="col-label">Alat angkutan yang dipergunakan</td>
            <td class="col-val" colspan="2">{{ $sppd['alat_angkutan'] }}</td>
          </tr>
          <tr>
            <td class="col-no">6.</td>
            <td class="col-label">
              <div>a. Tempat berangkat</div>
              <div>b. Tempat tujuan</div>
            </td>
            <td class="col-val" colspan="2">
              <div>a. {{ $sppd['tempat_berangkat'] }}</div>
              <div>b. {{ $sppd['tempat_tujuan'] }}</div>
            </td>
          </tr>
          <tr>
            <td class="col-no">7.</td>
            <td class="col-label">
              <div>a. Lamanya perjalanan dinas</div>
              <div>b. Tanggal Berangkat</div>
              <div>c. Tanggal harus kembali</div>
            </td>
            <td class="col-val" colspan="2">
              <div>a. {{ $sppd['durasi_hari'] }} hari</div>
              <div>b. {{ $sppd['tanggal_berangkat'] }}</div>
              <div>c. {{ $sppd['tanggal_kembali'] }}</div>
            </td>
          </tr>
          <tr>
            <td class="col-no">8.</td>
            <td class="col-label">Pengikut &nbsp;&nbsp;:&nbsp;&nbsp; N a m a</td>
            <td style="width: 24%; text-align: center;">Tanggal Lahir</td>
            <td style="width: 30%; text-align: center;">Hubungan Keluarga/Keterangan</td>
          </tr>
          <tr>
            <td class="col-no"></td>
            <td class="col-label" style="line-height: 1.85;">
              <div>1.</div>
              <div>2.</div>
              <div>3.</div>
              <div>4.</div>
            </td>
            <td></td>
            <td></td>
          </tr>
          <tr>
            <td class="col-no">9.</td>
            <td class="col-label">
              <div>Pembebanan anggaran:</div>
              <div>a. Instansi</div>
              <div>b. Akun</div>
            </td>
            <td class="col-val" colspan="2">
              <div>&nbsp;</div>
              <div>a. {{ $sppd['instansi_anggaran'] }}</div>
              <div>b. {{ $sppd['akun_anggaran'] }}</div>
            </td>
          </tr>
          <tr>
            <td class="col-no">10.</td>
            <td class="col-label">Keterangan Lain-lain</td>
            <td class="col-val" colspan="2">{{ $sppd['keterangan_lain'] }}</td>
          </tr>
        </table>

        <!-- Blok Pengesahan Kanan Bawah -->
        <table class="spd-sign-table">
          <tr>
            <td style="width: 48%;"></td>
            <td style="width: 52%;">
              <table style="width: 100%; border-collapse: collapse; margin-bottom: 4px;">
                <tr>
                  <td style="width: 38%;">Dikeluarkan di</td>
                  <td style="width: 4%;">:</td>
                  <td>{{ $sppd['tempat_berangkat'] }}</td>
                </tr>
                <tr>
                  <td>Tanggal</td>
                  <td>:</td>
                  <td>{{ $sppd['tanggal_dikeluarkan'] }}</td>
                </tr>
              </table>
              <div style="border-top: 1px solid #000; margin: 4px 0 8px;"></div>
              <div style="text-align: center;">
                <div>Pejabat Pembuat Komitmen</div>
                <div>{{ $ppk['jabatan'] }}</div>
                <div style="height: 62px;"></div>
                <div class="fw-bold">{{ $ppk['nama'] }}</div>
                <div>NIP. {{ $ppk['nip'] }}</div>
              </div>
            </td>
          </tr>
        </table>
      </div>

      <!-- ==================== HALAMAN BELAKANG SPD (VISUM ROMAWI I - VII) ==================== -->
      <div class="sppd-page">
        <table class="visum-table">
          <!-- I -->
          <tr>
            <td class="visum-cell"></td>
            <td class="visum-cell">
              <table class="visum-inner">
                <tr>
                  <td style="width: 16px;">I.</td>
                  <td style="width: 102px;">Berangkat dari<br><span style="font-size: 8pt;">(Tempat kedudukan)</span></td>
                  <td style="width: 8px;">:</td>
                  <td>{{ $sppd['tempat_berangkat'] }}</td>
                </tr>
                <tr>
                  <td></td>
                  <td>Ke</td>
                  <td>:</td>
                  <td>{{ $sppd['tempat_tujuan'] }}</td>
                </tr>
                <tr>
                  <td></td>
                  <td>Pada tanggal</td>
                  <td>:</td>
                  <td>{{ $sppd['tanggal_berangkat'] }}</td>
                </tr>
              </table>
              <div class="visum-sign">
                <div style="height: 52px;"></div>
                <div class="fw-bold text-decoration-underline">{{ $ppk['nama'] }}</div>
                <div>NIP. {{ $ppk['nip'] }}</div>
              </div>
            </td>
          </tr>

          <!-- II -->
          <tr>
            <td class="visum-cell">
              <table class="visum-inner">
                <tr>
                  <td style="width: 20px;">II.</td>
                  <td style="width: 88px;">Tiba di</td>
                  <td style="width: 8px;">:</td>
                  <td>{{ $sppd['tempat_tujuan'] }}</td>
                </tr>
                <tr>
                  <td></td>
                  <td>Pada tanggal</td>
                  <td>:</td>
                  <td>{{ $sppd['tanggal_berangkat'] }}</td>
                </tr>
                <tr>
                  <td></td>
                  <td>Jabatan</td>
                  <td>:</td>
                  <td>{{ $sppd['pejabat_tujuan_jabatan'] }}</td>
                </tr>
              </table>
              <div class="visum-sign">
                <div style="height: 50px;"></div>
                <div>( {{ $sppd['pejabat_tujuan_nama'] ?: '................................................' }} )</div>
                <div>NIP. {{ $sppd['pejabat_tujuan_nip'] }}</div>
              </div>
            </td>
            <td class="visum-cell">
              <table class="visum-inner">
                <tr>
                  <td style="width: 102px;">Berangkat dari</td>
                  <td style="width: 8px;">:</td>
                  <td>{{ $sppd['tempat_tujuan'] }}</td>
                </tr>
                <tr>
                  <td>Ke</td>
                  <td>:</td>
                  <td>{{ $sppd['tempat_berangkat'] }}</td>
                </tr>
                <tr>
                  <td>Pada tanggal</td>
                  <td>:</td>
                  <td>{{ $sppd['tanggal_kembali'] }}</td>
                </tr>
                <tr>
                  <td>Jabatan</td>
                  <td>:</td>
                  <td>{{ $sppd['pejabat_tujuan_jabatan'] }}</td>
                </tr>
              </table>
              <div class="visum-sign">
                <div style="height: 36px;"></div>
                <div>( {{ $sppd['pejabat_tujuan_nama'] ?: '................................................' }} )</div>
                <div>NIP. {{ $sppd['pejabat_tujuan_nip'] }}</div>
              </div>
            </td>
          </tr>

          <!-- III -->
          <tr>
            <td class="visum-cell">
              <table class="visum-inner">
                <tr><td style="width: 20px;">III.</td><td style="width: 88px;">Tiba di</td><td style="width: 8px;">:</td><td></td></tr>
                <tr><td></td><td>Pada tanggal</td><td>:</td><td></td></tr>
                <tr><td></td><td>Jabatan</td><td>:</td><td></td></tr>
              </table>
              <div class="visum-sign">
                <div style="height: 52px;"></div>
                <div>( ................................................ )</div>
                <div style="text-align: left; padding-left: 34px;">NIP.</div>
              </div>
            </td>
            <td class="visum-cell">
              <table class="visum-inner">
                <tr><td style="width: 102px;">Berangkat dari</td><td style="width: 8px;">:</td><td></td></tr>
                <tr><td>Ke</td><td>:</td><td></td></tr>
                <tr><td>Pada tanggal</td><td>:</td><td></td></tr>
                <tr><td>Jabatan</td><td>:</td><td></td></tr>
              </table>
              <div class="visum-sign">
                <div style="height: 38px;"></div>
                <div>( ................................................ )</div>
                <div style="text-align: left; padding-left: 34px;">NIP.</div>
              </div>
            </td>
          </tr>

          <!-- IV -->
          <tr>
            <td class="visum-cell">
              <table class="visum-inner">
                <tr><td style="width: 20px;">IV.</td><td style="width: 88px;">Tiba di</td><td style="width: 8px;">:</td><td></td></tr>
                <tr><td></td><td>Pada tanggal</td><td>:</td><td></td></tr>
                <tr><td></td><td>Jabatan</td><td>:</td><td></td></tr>
              </table>
              <div class="visum-sign">
                <div style="height: 52px;"></div>
                <div>( ................................................ )</div>
                <div style="text-align: left; padding-left: 34px;">NIP.</div>
              </div>
            </td>
            <td class="visum-cell">
              <table class="visum-inner">
                <tr><td style="width: 102px;">Berangkat dari</td><td style="width: 8px;">:</td><td></td></tr>
                <tr><td>Ke</td><td>:</td><td></td></tr>
                <tr><td>Pada tanggal</td><td>:</td><td></td></tr>
                <tr><td>Jabatan</td><td>:</td><td></td></tr>
              </table>
              <div class="visum-sign">
                <div style="height: 38px;"></div>
                <div>( ................................................ )</div>
                <div style="text-align: left; padding-left: 34px;">NIP.</div>
              </div>
            </td>
          </tr>

          <!-- V -->
          <tr>
            <td class="visum-cell">
              <table class="visum-inner">
                <tr>
                  <td style="width: 20px;">V.</td>
                  <td style="width: 96px;">Tiba kembali di<br><span style="font-size: 8pt;">(Tempat kedudukan)</span></td>
                  <td style="width: 8px;">:</td>
                  <td>{{ $sppd['tempat_berangkat'] }}</td>
                </tr>
                <tr>
                  <td></td>
                  <td>Pada tanggal</td>
                  <td>:</td>
                  <td>{{ $sppd['tanggal_kembali'] }}</td>
                </tr>
              </table>
              <div class="visum-sign">
                <div style="margin-top: 10px;">Pejabat Pembuat Komitmen</div>
                <div style="height: 52px;"></div>
                <div class="fw-bold text-decoration-underline">{{ $ppk['nama'] }}</div>
                <div>NIP. {{ $ppk['nip'] }}</div>
              </div>
            </td>
            <td class="visum-cell">
              <div style="font-size: 8.8pt; line-height: 1.4; text-align: justify;">
                Telah diperiksa, dengan keterangan bahwa perjalanan tersebut atas perintahnya dan semata-mata untuk kepentingan jabatan dalam waktu yang sesingkat-singkatnya.
              </div>
              <div class="visum-sign">
                <div style="margin-top: 12px;">Pejabat Pembuat Komitmen</div>
                <div style="height: 52px;"></div>
                <div class="fw-bold text-decoration-underline">{{ $ppk['nama'] }}</div>
                <div>NIP. {{ $ppk['nip'] }}</div>
              </div>
            </td>
          </tr>

          <!-- VI -->
          <tr>
            <td class="visum-cell" style="padding: 6px 10px;">VI. Catatan Lain-lain</td>
            <td class="visum-cell" style="padding: 6px 10px;">{{ $sppd['keterangan_lain'] }}</td>
          </tr>

          <!-- VII -->
          <tr>
            <td colspan="2" class="visum-cell" style="padding: 8px 10px;">
              <div>VII. PERHATIAN</div>
              <div style="margin-top: 4px; padding-left: 20px; text-align: justify; font-size: 8.8pt; line-height: 1.4;">
                PPK yang menerbitkan SPD, pegawai yang melakukan perjalanan dinas, para pejabat yang mengesahkan tanggal berangkat/tiba serta bendahara pengeluaran bertanggung jawab berdasarkan peraturan-peraturan keuangan negara, apabila negara menderita rugi akibat kesalahan, kelalaian dan kealpaannya.
              </div>
            </td>
          </tr>
        </table>
      </div>
    @endforeach
  </div>
</div>

<!-- ================= MODAL EDIT DETAIL SPPD ================= -->
<div class="modal fade no-print" id="editSppdModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <form action="{{ route('sppd.update', ['id' => $docId]) }}" method="POST" class="modal-content">
      @csrf
      <div class="modal-header border-bottom">
        <h6 class="modal-title fw-bold mb-0">Edit Detail SPPD</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="row g-3 mb-3">
          <div class="col-md-5">
            <label class="form-label small fw-semibold">Pejabat Pembuat Komitmen (PPK)</label>
            <select name="ppk_id" class="form-select form-select-sm">
              @foreach ($ppkList as $itemPpk)
                <option value="{{ (string) $itemPpk->_id }}" {{ (string) $itemPpk->_id === $ppk['id'] ? 'selected' : '' }}>
                  {{ $itemPpk->nama }} (NIP. {{ $itemPpk->nip }})
                </option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Nomor SPD</label>
            <input type="text" name="nomor_spd" class="form-control form-control-sm" value="{{ $sppd['nomor_spd'] }}">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Tanggal Dikeluarkan</label>
            <input type="text" name="tanggal_dikeluarkan" class="form-control form-control-sm" value="{{ $sppd['tanggal_dikeluarkan_raw'] ?: $sppd['tanggal_dikeluarkan'] }}">
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Tempat Berangkat</label>
            <input type="text" name="tempat_berangkat" class="form-control form-control-sm" value="{{ $sppd['tempat_berangkat'] }}">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Alat Angkutan</label>
            <input type="text" name="alat_angkutan" class="form-control form-control-sm" value="{{ $sppd['alat_angkutan'] }}">
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-semibold">Tingkat Biaya</label>
            <input type="text" name="tingkat_biaya" class="form-control form-control-sm" value="{{ $sppd['tingkat_biaya'] }}">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold">Akun Anggaran (No. 9b)</label>
            <input type="text" name="akun_anggaran" class="form-control form-control-sm" value="{{ $sppd['akun_anggaran'] }}">
          </div>
        </div>

        <div class="p-3 rounded-3 mb-4" style="background: #F8FAFC; border: 1px solid #E2E8F0;">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <span class="fw-semibold small text-dark">Penanggung Jawab Daerah Tujuan (Visum II)</span>
            <div class="d-flex align-items-center gap-2">
              <select id="lokasiMasterPicker" class="form-select form-select-sm" style="width: 260px; font-size: 0.78rem;">
                <option value="">-- Ambil dari Master Lokasi --</option>
                @foreach ($lokasiList as $lok)
                  <option value="{{ $lok->lokasi }}"
                          data-nama="{{ $lok->nama_pejabat }}"
                          data-nip="{{ $lok->nip }}"
                          data-jabatan="{{ $lok->jabatan }}">
                    {{ $lok->lokasi }} — {{ $lok->nama_pejabat }}
                  </option>
                @endforeach
              </select>
              <a href="{{ route('lokasi.index') }}" target="_blank" class="btn btn-sm btn-dlip-outline py-0 px-2" style="font-size: 0.75rem;">
                Kelola Master
              </a>
            </div>
          </div>

          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Nama Pejabat Tujuan</label>
              <input type="text" name="pejabat_tujuan_nama" id="inputPejabatNama" class="form-control form-control-sm" placeholder="Kosongkan untuk titik-titik manual" value="{{ $sppd['pejabat_tujuan_nama'] }}">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">NIP Pejabat Tujuan</label>
              <input type="text" name="pejabat_tujuan_nip" id="inputPejabatNip" class="form-control form-control-sm" placeholder="NIP pejabat tujuan" value="{{ $sppd['pejabat_tujuan_nip'] }}">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Jabatan Pejabat Tujuan</label>
              <input type="text" name="pejabat_tujuan_jabatan" id="inputPejabatJabatan" class="form-control form-control-sm" placeholder="Contoh: Kepala Seksi Serealia" value="{{ $sppd['pejabat_tujuan_jabatan'] }}">
            </div>
          </div>
        </div>

        <h6 class="fw-bold small mb-2">Detail Masing-masing Pelaksana (NIP, Pangkat/Golongan, Jabatan)</h6>
        <div class="table-responsive">
          <table class="table table-bordered table-sm align-middle small">
            <thead class="table-light">
              <tr>
                <th>Nama Pelaksana</th>
                <th>NIP</th>
                <th>Pangkat &amp; Golongan</th>
                <th>Jabatan / Instansi</th>
                <th style="width: 90px;">Tingkat</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($sppd['pelaksana'] as $p)
                <tr>
                  <td class="fw-semibold">{{ $p['nama'] }}</td>
                  <td><input type="text" name="pegawai[{{ $p['index'] }}][nip]" class="form-control form-control-sm" value="{{ $p['nip'] === '-' ? '' : $p['nip'] }}" placeholder="-"></td>
                  <td><input type="text" name="pegawai[{{ $p['index'] }}][pangkat_golongan]" class="form-control form-control-sm" value="{{ $p['pangkat_golongan'] === '-' ? '' : $p['pangkat_golongan'] }}" placeholder="Contoh: III/a Penata Muda"></td>
                  <td><input type="text" name="pegawai[{{ $p['index'] }}][jabatan_instansi]" class="form-control form-control-sm" value="{{ $p['jabatan_instansi'] }}"></td>
                  <td><input type="text" name="pegawai[{{ $p['index'] }}][tingkat_biaya]" class="form-control form-control-sm" value="{{ $p['tingkat_biaya'] }}"></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="mt-2">
          <label class="form-label small fw-semibold">Keterangan Lain-lain (No. 10 &amp; VI)</label>
          <input type="text" name="keterangan_lain" class="form-control form-control-sm" value="{{ $sppd['keterangan_lain'] }}">
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-dlip btn-sm px-4">Simpan Detail SPPD</button>
      </div>
    </form>
  </div>
</div>

<!-- ================= MODAL TAMBAH PPK BARU ================= -->
<div class="modal fade no-print" id="addPpkModal" tabindex="-1" aria-hidden="true">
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
          <input type="text" name="nama" class="form-control form-control-sm" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">NIP <span class="text-danger">*</span></label>
          <input type="text" name="nip" class="form-control form-control-sm" required>
        </div>
        <div class="mb-0">
          <label class="form-label small fw-semibold">Unit / Jabatan</label>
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

@push('css')
<style>
  .sppd-viewer {
    display: flex;
    justify-content: center;
    padding: 4px 0 36px;
  }

  .sppd-stack {
    display: flex;
    flex-direction: column;
    gap: 24px;
    align-items: center;
  }

  .sppd-person-banner {
    width: 210mm;
    background: #FFFFFF;
    border: 1px solid #D1D5DB;
    border-left: 4px solid #14532D;
    border-radius: 8px;
    padding: 8px 14px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.84rem;
  }

  .sppd-page {
    width: 210mm;
    min-height: 297mm;
    background: #FFFFFF;
    padding: 14mm 16mm;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 9.5pt;
    color: #000000;
    line-height: 1.4;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.08);
    border: 1px solid #D1D5DB;
    box-sizing: border-box;
  }

  .spd-kop {
    text-align: center;
    font-weight: 700;
    font-size: 10.5pt;
    line-height: 1.35;
    margin-bottom: 10px;
    color: #000000;
  }

  .spd-header-meta {
    width: 100%;
    border-collapse: collapse;
    font-size: 8.5pt;
    margin-bottom: 10px;
    color: #000000;
  }

  .spd-title {
    text-align: center;
    font-weight: 700;
    font-size: 10.5pt;
    margin-bottom: 10px;
    color: #000000;
  }

  .spd-table {
    width: 100%;
    border-collapse: collapse;
    border: 1px solid #000000;
    font-size: 9.2pt;
    color: #000000;
  }

  .spd-table td {
    border: 1px solid #000000;
    padding: 6px 8px;
    vertical-align: top;
  }

  .spd-table .col-no {
    width: 28px;
    text-align: center;
  }

  .spd-table .col-label {
    width: 42%;
  }

  .spd-sign-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 14px;
    font-size: 9.2pt;
    color: #000000;
  }

  /* Halaman 2: Visum */
  .visum-table {
    width: 100%;
    border-collapse: collapse;
    border: 1px solid #000000;
    font-size: 9pt;
    color: #000000;
  }

  .visum-cell {
    width: 50%;
    border: 1px solid #000000;
    padding: 8px 10px;
    vertical-align: top;
  }

  .visum-inner {
    width: 100%;
    border-collapse: collapse;
    font-size: 8.8pt;
  }

  .visum-inner td {
    padding: 1.5px 2px;
    vertical-align: top;
    border: none;
  }

  .visum-sign {
    text-align: center;
    margin-top: 4px;
    font-size: 8.8pt;
  }

  @media print {
    body { background: #FFFFFF !important; }
    .sppd-viewer { padding: 0 !important; display: block !important; }
    .sppd-stack { gap: 0 !important; display: block !important; }
    .sppd-page {
      width: 100% !important;
      min-height: 285mm !important;
      box-shadow: none !important;
      border: none !important;
      padding: 10mm 12mm !important;
      page-break-after: always;
      break-after: page;
    }
    .sppd-page:last-child { page-break-after: auto; break-after: auto; }
    @page { size: A4 portrait; margin: 0; }
  }
</style>
@endpush

@push('js')
<script>
document.getElementById('lokasiMasterPicker')?.addEventListener('change', function () {
    const opt = this.options[this.selectedIndex];
    if (!opt || !opt.value) return;
    document.getElementById('inputPejabatNama').value    = opt.dataset.nama || '';
    document.getElementById('inputPejabatNip').value     = opt.dataset.nip || '';
    document.getElementById('inputPejabatJabatan').value = opt.dataset.jabatan || '';
});
</script>
@endpush
@endsection
