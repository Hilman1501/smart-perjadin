<aside class="left-sidebar no-print">
  <div class="d-flex flex-column h-100">
    <!-- Baris Tombol Garis Tiga di dalam Sidebar -->
    <div class="sidebar-toggle-bar d-none d-xl-flex align-items-center justify-content-between">
      <span class="sidebar-toggle-label">NAVIGASI</span>
      <button type="button" class="btn-sidebar-inner-toggle" id="btnToggleSidebar" title="Persempit / Perlebar Sidebar" aria-label="Persempit atau Perlebar Sidebar">
        <i class="ti ti-menu-2"></i>
      </button>
    </div>

    <!-- Tombol Close khusus Mobile -->
    <div class="sidebar-toggle-bar d-flex d-xl-none align-items-center justify-content-between">
      <span class="sidebar-toggle-label">NAVIGASI</span>
      <button type="button" class="btn-sidebar-inner-toggle" id="btnCloseMobileSidebar" aria-label="Tutup Menu">
        <i class="ti ti-x"></i>
      </button>
    </div>

    <nav class="sidebar-nav scroll-sidebar flex-grow-1" data-simplebar="">
      <ul id="sidebarnav">
        <li class="sidebar-item">
          <a class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" title="Dashboard">
            <div class="sidebar-link-inner">
              <i class="ti ti-layout-dashboard"></i>
              <span class="hide-menu">Dashboard</span>
            </div>
          </a>
        </li>

        <li class="sidebar-item">
          <a class="sidebar-link {{ request()->routeIs('form') ? 'active' : '' }}" href="{{ route('form') }}" title="Input Laporan">
            <div class="sidebar-link-inner">
              <i class="ti ti-table"></i>
              <span class="hide-menu">Input Laporan</span>
            </div>
          </a>
        </li>

        <li class="sidebar-item">
          <a class="sidebar-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}" href="{{ route('laporan.index') }}" title="Daftar Laporan">
            <div class="sidebar-link-inner">
              <i class="ti ti-file-description"></i>
              <span class="hide-menu">Laporan</span>
            </div>
          </a>
        </li>

        <li class="sidebar-item">
          <a class="sidebar-link {{ request()->routeIs('sppd.*') ? 'active' : '' }}" href="{{ route('sppd.index') }}" title="SPPD">
            <div class="sidebar-link-inner">
              <i class="ti ti-clipboard-text"></i>
              <span class="hide-menu">SPPD</span>
            </div>
          </a>
        </li>

        <li class="sidebar-item">
          <a class="sidebar-link {{ request()->routeIs('invoice.*') ? 'active' : '' }}" href="{{ route('invoice.index') }}" title="Invoice Hotel">
            <div class="sidebar-link-inner">
              <i class="ti ti-receipt"></i>
              <span class="hide-menu">Invoice Hotel</span>
            </div>
          </a>
        </li>

        <li class="sidebar-item">
          <a class="sidebar-link {{ request()->routeIs('pelaksana.*') ? 'active' : '' }}" href="{{ route('pelaksana.index') }}" title="Data Pelaksana">
            <div class="sidebar-link-inner">
              <i class="ti ti-users"></i>
              <span class="hide-menu">Data Pelaksana</span>
            </div>
          </a>
        </li>

        <li class="sidebar-item">
          <a class="sidebar-link {{ request()->routeIs('lokasi.*') ? 'active' : '' }}" href="{{ route('lokasi.index') }}" title="Lokasi & Pejabat Daerah">
            <div class="sidebar-link-inner">
              <i class="ti ti-map-pin"></i>
              <span class="hide-menu">Lokasi &amp; Pejabat</span>
            </div>
          </a>
        </li>
      </ul>
    </nav>

    <div class="sidebar-unit-foot mt-auto">
      <strong>Direktorat Jenderal Lahan dan Irigasi Pertanian</strong>
    </div>
  </div>
</aside>
