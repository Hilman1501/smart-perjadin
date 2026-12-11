<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Laporan Dinas') — Direktorat Jenderal Lahan dan Irigasi Pertanian</title>

  <link rel="shortcut icon" type="image/jpeg" href="{{ asset('images/logo-dlip.jpg') }}"/>
  <link rel="stylesheet" href="{{ asset('assets/libs/simplebar/dist/simplebar.css') }}"/>
  <link rel="stylesheet" href="{{ asset('assets/css/icons/tabler-icons/tabler-icons.css') }}"/>
  <link rel="stylesheet" href="{{ asset('assets/css/styles.min.css') }}?v={{ filemtime(public_path('assets/css/styles.min.css')) }}"/>
  <link rel="stylesheet" href="{{ asset('assets/css/kementan-theme.css') }}?v={{ filemtime(public_path('assets/css/kementan-theme.css')) }}"/>

  @stack('css')
</head>

<body>
<div class="page-wrapper"
     id="main-wrapper"
     data-layout="vertical"
     data-navbarbg="skin6"
     data-sidebartype="full"
     data-sidebar-position="fixed"
     data-header-position="fixed">

  @include('layouts.partials.sidebar')

  <div class="body-wrapper">
    @include('layouts.partials.nav')

    <div class="body-wrapper-inner">
      <div class="container-fluid">
        @if (session('success'))
          <div class="alert alert-success alert-dismissible fade show py-2 px-3 small no-print" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="alert"></button>
          </div>
        @endif

        @if (session('error'))
          <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small no-print" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="alert"></button>
          </div>
        @endif

        @yield('content')
      </div>
    </div>

    @include('layouts.partials.footer')
  </div>
</div>

<script src="{{ asset('assets/libs/jquery/dist/jquery.min.js') }}"></script>
<script src="{{ asset('assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/js/sidebarmenu.js') }}"></script>
<script src="{{ asset('assets/js/app.min.js') }}"></script>
<script src="{{ asset('assets/libs/simplebar/dist/simplebar.js') }}"></script>

<script>
(function () {
    const wrapper = document.getElementById('main-wrapper');
    const toggleBtn = document.getElementById('btnToggleSidebar');
    const mobileBtn = document.getElementById('btnMobileSidebar');
    const closeMobileBtn = document.getElementById('btnCloseMobileSidebar');
    const STORAGE_KEY = 'dlip_sidebar_collapsed';

    if (!wrapper) return;

    if (window.innerWidth >= 1200 && localStorage.getItem(STORAGE_KEY) === '1') {
        wrapper.classList.add('sidebar-collapsed');
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            const collapsed = wrapper.classList.toggle('sidebar-collapsed');
            localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
        });
    }

    if (mobileBtn) {
        mobileBtn.addEventListener('click', function () {
            wrapper.classList.toggle('show-sidebar');
        });
    }

    if (closeMobileBtn) {
        closeMobileBtn.addEventListener('click', function () {
            wrapper.classList.remove('show-sidebar');
        });
    }
})();
</script>

@stack('js')
</body>
</html>
