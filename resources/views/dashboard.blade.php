@extends('layouts.partials.main')

@section('title', 'Dashboard')
@section('page_heading', 'Dashboard')

@section('content')
<div class="d-flex flex-column gap-4">

  <!-- Modern Welcome Strip -->
  <div class="dash-welcome">
    <div class="row align-items-center g-3">
      <div class="col-lg-8">
        <div class="d-flex align-items-center gap-2 mb-2">
          <span class="badge rounded-pill px-3 py-1 fw-semibold" style="background: #DCFCE7; color: #166534; font-size: 0.72rem;">
            <i class="ti ti-sparkles"></i> Smart Report AI Aktif
          </span>
        </div>
        <h4 class="fw-bold mb-1" style="color: #14452B; letter-spacing: -0.3px;">
          Sistem Laporan Perjalanan Dinas Otomatis
        </h4>
        <p class="text-muted small mb-0" style="max-width: 620px; line-height: 1.55;">
          Kelola data perjalanan dinas Direktorat Jenderal Lahan dan Irigasi Pertanian
      </div>
      <div class="col-lg-4 text-lg-end">
        <a href="{{ route('form') }}" class="btn btn-dlip-gold px-4 py-2 d-inline-flex align-items-center gap-2">
          <i class="ti ti-table-plus fs-5"></i>
          <span>Mulai Input &amp; Generate</span>
        </a>
      </div>
    </div>
  </div>

  <!-- 4 KPI Stat Cards Modern -->
  <div class="row g-3">
    <div class="col-6 col-xl-3">
      <div class="stat-card accent-gold d-flex align-items-start justify-content-between gap-2">
        <div>
          <div class="stat-label">Total Laporan</div>
          <div class="stat-value" style="color: #A16207;">{{ $stats['total'] }}</div>
          <div class="stat-sub">Tersimpan di MongoDB</div>
        </div>
        <div class="stat-icon-mini is-gold"><i class="ti ti-files"></i></div>
      </div>
    </div>

    <div class="col-6 col-xl-3">
      <div class="stat-card accent-green d-flex align-items-start justify-content-between gap-2">
        <div>
          <div class="stat-label">Siap Cetak (Final)</div>
          <div class="stat-value" style="color: #15803D;">{{ $stats['final'] }}</div>
          <div class="stat-sub">Narasi BAB I–VIII selesai</div>
        </div>
        <div class="stat-icon-mini is-green"><i class="ti ti-circle-check"></i></div>
      </div>
    </div>

    <div class="col-6 col-xl-3">
      <div class="stat-card accent-amber d-flex align-items-start justify-content-between gap-2">
        <div>
          <div class="stat-label">Draft</div>
          <div class="stat-value" style="color: #C2410C;">{{ $stats['draft'] }}</div>
          <div class="stat-sub">Menunggu di-generate</div>
        </div>
        <div class="stat-icon-mini is-amber"><i class="ti ti-file-pencil"></i></div>
      </div>
    </div>

    <div class="col-6 col-xl-3">
      <div class="stat-card accent-water d-flex align-items-start justify-content-between gap-2">
        <div>
          <div class="stat-label">Wilayah Tujuan</div>
          <div class="stat-value" style="color: #0369A1;">{{ $stats['wilayah_unik'] }}</div>
          <div class="stat-sub">{{ $stats['pelaksana_unik'] }} pelaksana tercatat</div>
        </div>
        <div class="stat-icon-mini is-water"><i class="ti ti-map-pin"></i></div>
      </div>
    </div>
  </div>

  <!-- Laporan Terbaru -->
  <div class="row g-3">
    <div class="col-12">
      <div class="card h-100">
        <div class="card-body p-4">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
              <h6 class="fw-bold mb-0">Laporan, SPPD &amp; Invoice Hotel Terbaru</h6>
              <span class="text-muted" style="font-size: 0.76rem;">1 inputan langsung menghasilkan Laporan, SPPD, dan Invoice Hotel siap cetak/PDF</span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <form method="GET" action="{{ route('dashboard') }}" class="d-inline-flex align-items-center gap-1">
                <select name="per_page" class="form-select form-select-sm" style="width: 82px; font-size: 0.76rem;" onchange="this.form.submit()" title="Jumlah data per halaman">
                  @foreach ([5, 10, 25] as $opt)
                    <option value="{{ $opt }}" {{ ($perPage ?? 5) === $opt ? 'selected' : '' }}>{{ $opt }} / hal</option>
                  @endforeach
                </select>
              </form>
              <a href="{{ route('laporan.index') }}" class="btn btn-sm btn-dlip-outline">Daftar Laporan</a>
              <a href="{{ route('sppd.index') }}" class="btn btn-sm btn-dlip-outline">Daftar SPPD</a>
              <a href="{{ route('invoice.index') }}" class="btn btn-sm btn-dlip-outline">Invoice Hotel</a>
              @if ($stats['total'] > 0)
                <a href="{{ route('paket.zip.all') }}" class="btn btn-sm btn-dlip" title="Unduh semua perjalanan dalam 1 file ZIP (1 folder per perjalanan berisi Laporan, SPPD & Invoice)">
                  <i class="ti ti-folder-down"></i> Semua ZIP
                </a>
              @endif
              <a href="{{ route('form') }}" class="btn btn-sm btn-dlip-outline">Kelola Semua &rarr;</a>
            </div>
          </div>

          @if ($recentLaporan->isEmpty())
            <div class="text-center py-5 text-muted border rounded-3 bg-light">
              <i class="ti ti-file-plus fs-8 d-block mb-2 text-muted"></i>
              <p class="mb-2 small">Belum ada data laporan di database <code>laporan_dinas</code>.</p>
              <a href="{{ route('form') }}" class="btn btn-dlip btn-sm">Mulai Input Data</a>
            </div>
          @else
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0 small">
                <thead class="table-dlip-head">
                  <tr>
                    <th>Kegiatan &amp; Lokasi</th>
                    <th>Pelaksana &amp; PPK</th>
                    <th>Status</th>
                    <th class="text-end">Dokumen (Laporan, SPPD &amp; Invoice)</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($recentLaporan as $item)
                    @php
                      $isFinal = ($item->status ?? 'draft') === 'final';
                      $namaList = is_array($item->nama) ? $item->nama : [];
                      $docId = (string) $item->_id;
                      $ppkObj = ($item->ppk_id && isset($ppkMap[$item->ppk_id])) ? $ppkMap[$item->ppk_id] : $defaultPpk;
                    @endphp
                    <tr>
                      <td>
                        <div class="d-flex align-items-center gap-3">
                          <div class="activity-avatar">
                            <i class="ti ti-file-description"></i>
                          </div>
                          <div>
                            <div class="fw-semibold text-dark">{{ $item->maksud_tujuan ?: 'Kegiatan Dinas' }}</div>
                            <div class="text-muted" style="font-size: 0.76rem;">
                              <i class="ti ti-map-pin"></i> {{ $item->tempat_tujuan ?: '-' }} &bull; {{ $item->tanggal_mulai ?: '-' }}
                            </div>
                          </div>
                        </div>
                      </td>
                      <td>
                        <div class="text-dark fw-medium">{{ count($namaList) ? implode(', ', $namaList) : '-' }}</div>
                        <div class="text-muted" style="font-size: 0.74rem;">
                          PPK: {{ $ppkObj->nama ?? 'Parwoto, S.Sos.' }}
                        </div>
                      </td>
                      <td>
                        @if ($isFinal)
                          <span class="badge rounded-pill px-2 py-1 fw-semibold" style="background:#DCFCE7; color:#166534;">Final</span>
                        @else
                          <span class="badge rounded-pill px-2 py-1 fw-semibold" style="background:#FEF3C7; color:#92400E;">Draft</span>
                        @endif
                      </td>
                      <td class="text-end text-nowrap">
                        <a href="{{ route('laporan.kertas.pdf', ['id' => $docId]) }}" class="btn btn-sm btn-dlip py-1 px-2" style="font-size: 0.76rem;" title="Unduh PDF Laporan">
                          <i class="ti ti-file-type-pdf"></i> Laporan
                        </a>
                        <a href="{{ route('sppd.pdf', ['id' => $docId]) }}" class="btn btn-sm btn-dlip-outline py-1 px-2 ms-1" style="font-size: 0.76rem;" title="Unduh PDF SPPD">
                          <i class="ti ti-file-type-pdf"></i> SPPD
                        </a>
                        <a href="{{ route('invoice.show', ['id' => $docId]) }}" class="btn btn-sm btn-dlip-outline py-1 px-2 ms-1" style="font-size: 0.76rem;" title="Lihat & Atur Invoice Hotel">
                          <i class="ti ti-receipt"></i> Invoice
                        </a>
                        <a href="{{ route('paket.zip.one', ['id' => $docId]) }}" class="btn btn-sm btn-dlip-gold py-1 px-2 ms-1" style="font-size: 0.76rem;" title="Unduh 1 Folder ZIP gabungan (Laporan + SPPD + Invoice Hotel)">
                          <i class="ti ti-folder-down"></i> Paket ZIP
                        </a>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
              <div class="text-muted small">
                Menampilkan <strong>{{ $recentLaporan->firstItem() ?? 0 }}</strong>&ndash;<strong>{{ $recentLaporan->lastItem() ?? 0 }}</strong> dari <strong>{{ $recentLaporan->total() }}</strong> data
              </div>
              <div class="dlip-pagination">
                {{ $recentLaporan->onEachSide(1)->links('pagination::bootstrap-5') }}
              </div>
            </div>
          @endif
        </div>
      </div>
    </div>
    </div>
  </div>

</div>
@endsection
