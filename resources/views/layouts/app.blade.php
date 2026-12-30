@if(request()->header('X-Laporan-Live') === '1')
    @yield('content')
@else
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="KABITA — Kabupaten Bandung Informasi Transformasi dan Aspirasi">
    <title>@yield('title', 'Beranda') | KABITA - Kabupaten Bandung</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"DM Sans"', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
                    },
                    colors: {
                        primary: { DEFAULT: '#0057D8', dark: '#0044AA', light: '#EBF3FF' },
                        secondary: { DEFAULT: '#00875A', dark: '#006644' },
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #1E293B;
            background-color: #FFFFFF;
        }
        #app-sidebar {
            transition: transform 0.25s ease;
            transform: translateX(-100%);
            z-index: 9999 !important;
        }
        #app-sidebar.open {
            transform: translateX(0);
        }
        #sidebar-overlay {
            transition: opacity 0.25s ease;
            opacity: 0;
            pointer-events: none;
            z-index: 9990 !important;
        }
        #sidebar-overlay.open {
            opacity: 1;
            pointer-events: all;
        }
        .sidebar-nav-link.active {
            background-color: #EBF3FF;
            color: #0057D8;
            font-weight: 600;
        }
    </style>
    @stack('styles')
</head>
<body class="antialiased bg-white text-slate-800">

{{-- Sidebar Overlay (Mobile / Drawer) --}}
<div id="sidebar-overlay"
     class="fixed inset-0 bg-slate-900/30"
     onclick="closeSidebar()"></div>

{{-- ═══════════════ DRAWER MENU ═══════════════ --}}
<aside id="app-sidebar"
       class="fixed top-0 left-0 h-full w-72 bg-white border-r border-slate-200 flex flex-col shadow-xl">

    <div class="flex items-center justify-between px-6 h-20 border-b border-slate-100 flex-shrink-0">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5">
            <svg class="w-7 h-7 text-[#0057D8]" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect width="32" height="32" rx="8" fill="#0057D8"/>
                <path d="M10 9V23M10 16L18 9M14 13L21 23" stroke="white" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="22" cy="10" r="2.2" fill="#38BDF8"/>
            </svg>
            <div>
                <span class="font-bold text-lg text-[#0057D8] tracking-normal block leading-none">Kabita</span>
                <span class="text-[11px] text-slate-500 block mt-0.5">Kabupaten Bandung</span>
            </div>
        </a>
        <button onclick="closeSidebar()"
                class="w-8 h-8 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition-colors"
                title="Tutup">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-4 py-5 space-y-1">
        <a href="{{ route('home') }}"
           class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[15px] text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('home') ? 'active' : '' }}">
            <span>Beranda</span>
        </a>
        <a href="{{ route('peta.index') }}"
           class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[15px] text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('peta.*') ? 'active' : '' }}">
            <span>Peta Laporan Warga</span>
        </a>
        <a href="{{ route('guest.laporan.lacak') }}"
           class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[15px] text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('guest.laporan.lacak*') ? 'active' : '' }}">
            <span>Lacak Laporan</span>
        </a>
        <a href="{{ route('transportasi.index') }}"
           class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[15px] text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('transportasi.*') ? 'active' : '' }}">
            <span>Transportasi Publik</span>
        </a>
        <a href="{{ route('informasi-layanan.index') }}"
           class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[15px] text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('informasi-layanan.*') ? 'active' : '' }}">
            <span>Panduan Layanan</span>
        </a>
        <a href="{{ route('guest.laporan.create') }}"
           class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[15px] text-[#0052CC] bg-[#EBF3FF] font-semibold hover:bg-blue-100 transition-colors mt-2">
            <span>Lapor Cepat</span>
        </a>

        @auth
            <div class="pt-4 mt-4 border-t border-slate-100">
                @if(auth()->user()->isAdminOrDinas())
                    <p class="px-3.5 pb-2 text-xs font-medium text-slate-400">
                        {{ auth()->user()->isDinas() ? 'Portal Instansi Dinas' : 'Panel Administrator' }}
                    </p>
                    <a href="{{ route('admin.dashboard') }}"
                       class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[15px] text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <span>Dashboard Analitik</span>
                    </a>
                    <a href="{{ route('admin.laporan.index') }}"
                       class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[15px] text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}">
                        <span>Kelola Laporan</span>
                    </a>
                    <a href="{{ route('admin.antrian') }}"
                       class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[15px] text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('admin.antrian') ? 'active' : '' }}">
                        <span>Antrean Verifikasi</span>
                    </a>
                @else
                    <p class="px-3.5 pb-2 text-xs font-medium text-slate-400">Akun Warga</p>
                    <a href="{{ route('warga.laporan.create') }}"
                       class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[15px] text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('warga.laporan.create') ? 'active' : '' }}">
                        <span>Buat Laporan Baru</span>
                    </a>
                    <a href="{{ route('warga.laporan.cepat') }}"
                       class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[15px] text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('warga.laporan.cepat') ? 'active' : '' }}">
                        <span>Lapor Cepat</span>
                    </a>
                    <a href="{{ route('warga.laporan.index') }}"
                       class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[15px] text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('warga.laporan.index') ? 'active' : '' }}">
                        <span>Riwayat Laporan Saya</span>
                    </a>
                @endif
            </div>
        @else
            <div class="pt-5 mt-5 border-t border-slate-100 space-y-2">
                <a href="{{ route('login') }}"
                   class="block w-full text-center px-4 py-2.5 rounded-full text-sm font-semibold text-[#0057D8] bg-[#EBF3FF] hover:bg-blue-100 transition-colors">
                    Masuk
                </a>
                <a href="{{ route('register') }}"
                   class="block w-full text-center px-4 py-2.5 rounded-full text-sm font-semibold text-white bg-[#0057D8] hover:bg-[#0044AA] transition-colors">
                    Daftar Akun Warga
                </a>
            </div>
        @endguest
    </nav>
</aside>

{{-- ═══════════════ TOP NAVBAR (JAKI STYLE) ═══════════════ --}}
<header class="fixed top-0 inset-x-0 z-[9900] bg-white border-b border-slate-100">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-20">

            {{-- Brand Wordmark --}}
            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar()"
                        class="md:hidden p-2 -ml-2 rounded-lg text-slate-600 hover:bg-slate-100 focus:outline-none"
                        aria-label="Menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
                    <svg class="w-8 h-8 text-[#0057D8] flex-shrink-0" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect width="32" height="32" rx="9" fill="#0057D8"/>
                        <path d="M10 9V23M10 16L18 9M14 13L21 23" stroke="white" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="22" cy="10" r="2.2" fill="#38BDF8"/>
                    </svg>
                    <div>
                        <span class="font-bold text-2xl text-[#0057D8] tracking-tight block leading-none">Kabita</span>
                        <span class="block text-[11px] text-slate-400 font-normal mt-1 leading-none">
                            Kabupaten Bandung
                        </span>
                    </div>
                </a>
            </div>

            {{-- Center Navigation Links (Clean like JAKI) --}}
            <nav class="hidden md:flex items-center gap-5 lg:gap-6 text-sm">
                <a href="{{ route('home') }}"
                   class="py-1 whitespace-nowrap transition-colors {{ request()->routeIs('home') ? 'text-[#0057D8] font-semibold' : 'text-slate-600 hover:text-[#0057D8] font-medium' }}">
                    Beranda
                </a>
                <a href="{{ route('peta.index') }}"
                   class="py-1 whitespace-nowrap transition-colors {{ request()->routeIs('peta.*') ? 'text-[#0057D8] font-semibold' : 'text-slate-600 hover:text-[#0057D8] font-medium' }}">
                    Peta Laporan
                </a>
                <a href="{{ route('guest.laporan.lacak') }}"
                   class="py-1 whitespace-nowrap transition-colors {{ request()->routeIs('guest.laporan.lacak*') ? 'text-[#0057D8] font-semibold' : 'text-slate-600 hover:text-[#0057D8] font-medium' }}">
                    Lacak Laporan
                </a>
                <a href="{{ route('transportasi.index') }}"
                   class="py-1 whitespace-nowrap transition-colors {{ request()->routeIs('transportasi.*') ? 'text-[#0057D8] font-semibold' : 'text-slate-600 hover:text-[#0057D8] font-medium' }}">
                    Transportasi
                </a>
                <a href="{{ route('informasi-layanan.index') }}"
                   class="py-1 whitespace-nowrap transition-colors {{ request()->routeIs('informasi-layanan.*') ? 'text-[#0057D8] font-semibold' : 'text-slate-600 hover:text-[#0057D8] font-medium' }}">
                    Informasi Layanan
                </a>
            </nav>

            {{-- Right Actions --}}
            <div class="flex items-center gap-2.5 flex-shrink-0">
                <a href="{{ route('guest.laporan.create') }}"
                   class="hidden sm:inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#EBF3FF] hover:bg-blue-100 text-[#0052CC] text-sm font-semibold whitespace-nowrap transition-colors">
                    <span>Lapor Cepat</span>
                </a>

                @auth
                    <a href="{{ route('notifikasi.index') }}"
                       class="relative p-2 rounded-full text-slate-600 hover:bg-slate-100 transition-colors"
                       title="Notifikasi">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                  d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        @php $nb = auth()->user()->unreadNotifikasisCount(); @endphp
                        @if($nb > 0)
                            <span class="absolute top-1 right-1 w-4 h-4 bg-red-600 text-white text-[10px] font-semibold rounded-full flex items-center justify-center">
                                {{ $nb > 9 ? '9+' : $nb }}
                            </span>
                        @endif
                    </a>

                    <div class="relative" id="profile-dropdown-container">
                        <button onclick="toggleProfileDropdown()"
                                type="button"
                                class="flex items-center gap-2 pl-1.5 pr-3 py-1 rounded-full bg-slate-100 hover:bg-slate-200/70 transition-colors focus:outline-none">
                            <div class="w-7 h-7 rounded-full bg-[#0057D8] flex items-center justify-center text-white font-semibold text-xs">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </div>
                            <span class="hidden sm:block text-sm font-medium text-slate-700 max-w-[110px] truncate">
                                {{ explode(' ', auth()->user()->name)[0] }}
                            </span>
                            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div id="profile-dropdown"
                             class="hidden absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-lg border border-slate-100 py-2 z-50">
                            <div class="px-4 py-2.5 border-b border-slate-100">
                                <p class="text-sm font-semibold text-slate-800 truncate">{{ auth()->user()->name }}</p>
                                <p class="text-xs text-slate-500 truncate">{{ auth()->user()->email }}</p>
                            </div>
                            @if(auth()->user()->isAdminOrDinas())
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Dashboard Admin</a>
                            @else
                                <a href="{{ route('warga.laporan.index') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Laporan Saya</a>
                            @endif
                            <a href="{{ route('profil.edit') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Profil Saya</a>
                            <a href="{{ route('notifikasi.index') }}" class="flex items-center justify-between px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <span>Notifikasi</span>
                                @if($nb > 0)
                                    <span class="bg-red-600 text-white text-[10px] font-semibold px-1.5 py-0.5 rounded-full">{{ $nb }}</span>
                                @endif
                            </a>
                            <div class="border-t border-slate-100 my-1"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 font-medium">
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-medium text-slate-600 hover:text-[#0057D8] px-3 py-2 transition-colors">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="inline-flex items-center px-5 py-2.5 rounded-full bg-[#0057D8] hover:bg-[#0044AA] text-white text-sm font-semibold transition-colors">
                        Daftar
                    </a>
                @endauth
            </div>

        </div>
    </div>
</header>

{{-- Flash Messages --}}
@if(session('success') || session('error'))
    <div class="fixed top-24 right-4 z-[9950] max-w-sm" id="flash-msg">
        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-2xl shadow-md flex items-center gap-2 text-sm">
                <span class="text-emerald-600 font-bold">✓</span> {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="bg-red-50 border border-red-200 text-red-900 px-4 py-3 rounded-2xl shadow-md flex items-center gap-2 text-sm">
                <span class="text-red-600 font-bold">✕</span> {{ session('error') }}
            </div>
        @endif
    </div>
    <script>setTimeout(function(){var e=document.getElementById('flash-msg');if(e){e.style.opacity='0';e.style.transition='opacity .4s';setTimeout(function(){e.remove();},400);}},4000);</script>
@endif

<div id="app-content-wrapper" class="min-h-screen flex flex-col">
    <main class="pt-20 flex-1">
        @yield('content')
    </main>

    {{-- ═══════════════ FOOTER (JAKI STYLE) ═══════════════ --}}
    <footer class="bg-[#F5F8FC] border-t border-slate-200/60 text-slate-600 py-14 mt-20">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-10">
                <div class="md:col-span-5">
                    <div class="flex items-center gap-2.5 mb-4">
                        <svg class="w-8 h-8 text-[#0057D8]" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect width="32" height="32" rx="9" fill="#0057D8"/>
                            <path d="M10 9V23M10 16L18 9M14 13L21 23" stroke="white" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="22" cy="10" r="2.2" fill="#38BDF8"/>
                        </svg>
                        <span class="font-bold text-2xl text-[#0057D8] tracking-tight">Kabita</span>
                    </div>
                    <p class="text-sm font-medium text-slate-800 mb-1">
                        Kabupaten Bandung Informasi Transformasi dan Aspirasi
                    </p>
                    <p class="text-sm text-slate-500 leading-relaxed max-w-sm">
                        Platform layanan warga terintegrasi untuk pelaporan masalah lingkungan, fasilitas publik, serta informasi rute transportasi umum di wilayah Kabupaten Bandung.
                    </p>
                </div>

                <div class="md:col-span-4">
                    <h4 class="text-slate-900 text-sm font-semibold mb-3">Layanan Warga</h4>
                    <ul class="space-y-2.5 text-sm text-slate-600">
                        <li><a href="{{ route('warga.laporan.cepat') }}" class="hover:text-[#0057D8] transition-colors">Lapor Cepat Warga</a></li>
                        <li><a href="{{ route('peta.index') }}" class="hover:text-[#0057D8] transition-colors">Peta Persebaran Masalah</a></li>
                        <li><a href="{{ route('transportasi.index') }}" class="hover:text-[#0057D8] transition-colors">Rute & Jadwal Transportasi</a></li>
                        <li><a href="{{ route('informasi-layanan.index') }}" class="hover:text-[#0057D8] transition-colors">Panduan Penggunaan KABITA</a></li>
                    </ul>
                </div>

                <div class="md:col-span-3">
                    <h4 class="text-slate-900 text-sm font-semibold mb-3">Hubungi Kami</h4>
                    <p class="text-sm text-slate-600">Soreang, Kabupaten Bandung</p>
                    <p class="text-sm text-slate-500 mt-1">layanan@kabita.bandungkab.go.id</p>
                </div>
            </div>

            <div class="border-t border-slate-200/80 mt-10 pt-6 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500">
                <span>&copy; {{ date('Y') }} KABITA — Kabupaten Bandung Informasi Transformasi dan Aspirasi.</span>
                <span class="mt-2 sm:mt-0">Kelompok C · Proyek Perangkat Lunak SI-48-09</span>
            </div>
        </div>
    </footer>
</div>

<script>
var sidebar = document.getElementById('app-sidebar');
var overlay = document.getElementById('sidebar-overlay');

function openSidebar() {
    if (!sidebar) return;
    sidebar.classList.add('open');
    if (overlay) overlay.classList.add('open');
}

function closeSidebar() {
    if (!sidebar) return;
    sidebar.classList.remove('open');
    if (overlay) overlay.classList.remove('open');
}

function toggleSidebar() {
    if (!sidebar) return;
    if (sidebar.classList.contains('open')) {
        closeSidebar();
    } else {
        openSidebar();
    }
}

function toggleProfileDropdown() {
    var dropdown = document.getElementById('profile-dropdown');
    if (dropdown) dropdown.classList.toggle('hidden');
}

document.addEventListener('click', function(e) {
    var container = document.getElementById('profile-dropdown-container');
    var dropdown = document.getElementById('profile-dropdown');
    if (container && dropdown && !container.contains(e.target)) {
        dropdown.classList.add('hidden');
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        var dropdown = document.getElementById('profile-dropdown');
        if (dropdown) dropdown.classList.add('hidden');
        closeSidebar();
    }
});
</script>

<script src="{{ asset('js/laporan-live.js') }}"></script>
@stack('scripts')
</body>
</html>
@endif
