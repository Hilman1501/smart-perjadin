<header class="app-header no-print">
  <div class="dlip-header-bar">
    <div class="d-flex align-items-center gap-3">
      <!-- Tombol buka drawer khusus mobile -->
      <button type="button" class="btn-sidebar-toggle d-xl-none" id="btnMobileSidebar" aria-label="Menu">
        <i class="ti ti-menu-2"></i>
      </button>

      <!-- Logo & Identitas Tetap Stabil di Navbar -->
      <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none">
        <img src="{{ asset('images/logo-dlip.jpg') }}" alt="Logo" class="dlip-brand-logo" />
        <div class="d-flex flex-column">
          <span class="fw-bold text-white" style="font-size: 0.95rem; line-height: 1.2;">
            Laporan Dinas
          </span>
          <span class="d-none d-sm-inline" style="font-size: 0.72rem; color: rgba(255,255,255,0.85);">
            Direktorat Jenderal Lahan dan Irigasi Pertanian
          </span>
        </div>
      </a>
    </div>

    @php
      $geminiReady = config('services.gemini.mode') === 'gemini' && trim((string) config('services.gemini.key')) !== '';
    @endphp
    <div class="d-flex align-items-center gap-2 gap-md-3">
      <a href="{{ route('panduan.download') }}"
         class="nav-ai-pill text-decoration-none"
         style="cursor: pointer;"
         title="Unduh Buku Panduan Penggunaan Aplikasi (Format Microsoft Word .docx)">
        <i class="ti ti-book-download" style="font-size: 0.95rem; color: #FDE047;"></i>
        <span>Unduh Panduan (.docx)</span>
      </a>

      <span class="nav-ai-pill" title="{{ $geminiReady ? 'Menggunakan Gemini AI (' . config('services.gemini.model') . ') dengan fallback lokal otomatis' : 'Mode Lokal aktif — isi GEMINI_API_KEY di .env untuk mengaktifkan Gemini AI Free Tier' }}">
        <span class="nav-ai-dot"></span>
        <span>{{ $geminiReady ? 'Gemini AI' : 'Smart Report AI' }}</span>
        <span class="d-none d-sm-inline" style="color: #BBF7D0;">&bull; {{ $geminiReady ? 'Aktif' : 'Lokal' }}</span>
      </span>
    </div>
  </div>
</header>
