<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="KABITA — Kabupaten Bandung Informasi Transformasi dan Aspirasi">
    <title>@yield('title', 'Beranda') — KABITA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                    },
                    colors: {
                        primary: { DEFAULT: '#0F766E', dark: '#115E59', light: '#14B8A6' },
                        secondary: { DEFAULT: '#1E40AF', dark: '#1E3A8A' },
                    }
                }
            }
        }
    </script>
    <style>
        #app-sidebar {
            transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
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
            background-color: #F0FDFA;
            color: #0F766E;
            font-weight: 600;
        }
        #app-content-wrapper {
            transition: margin-left 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        nav.app-top-nav {
            transition: left 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        @media (min-width: 1024px) {
            body.sidebar-open #app-content-wrapper {
                margin-left: 17rem;
            }
            body.sidebar-open nav.app-top-nav {
                left: 17rem;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="font-sans antialiased bg-[#F8FAFC] text-slate-900">

{{-- Mobile Sidebar Overlay --}}
<div id="sidebar-overlay"
     class="fixed inset-0 bg-slate-900/20 lg:hidden"
     onclick="closeSidebar()"></div>

{{-- ═══════════════ SIDEBAR ═══════════════ --}}
<aside id="app-sidebar"
       class="fixed top-0 left-0 h-full w-[17rem] bg-white border-r border-slate-200/80 flex flex-col">

    {{-- Header --}}
    <div class="flex items-center justify-between px-5 h-16 border-b border-slate-100 flex-shrink-0">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-teal-700 flex items-center justify-center text-white font-bold text-sm">
                K
            </div>
            <div>
                <span class="font-bold text-base tracking-tight text-slate-900 block leading-none">KABITA</span>
                <span class="text-[10px] text-slate-500 font-medium block mt-0.5">Kab. Bandung</span>
            </div>
        </a>
        <button onclick="closeSidebar()"
                class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors"
                title="Tutup Menu">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    {{-- Nav --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
        @auth
            @if(auth()->user()->isAdminOrDinas())
                <p class="px-3 pt-1 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    {{ auth()->user()->isDinas() ? 'Portal Dinas' : 'Administrasi' }}
                </p>
                @if(auth()->user()->isDinas() && auth()->user()->instansi)
                    <div class="mx-3 mb-2 px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-[11px] font-medium text-slate-700 leading-snug">
                        {{ auth()->user()->instansi }}
                    </div>
                @endif
                <a href="{{ route('admin.dashboard') }}"
                   class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <span>Dashboard Analitik</span>
                </a>
                <a href="{{ route('admin.laporan.index') }}"
                   class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}">
                    <span>Kelola Laporan</span>
                </a>
                <a href="{{ route('admin.antrian') }}"
                   class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('admin.antrian') ? 'active' : '' }}">
                    <span>Antrean Verifikasi</span>
                </a>
                <a href="{{ route('admin.riwayat') }}"
                   class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('admin.riwayat') ? 'active' : '' }}">
                    <span>Riwayat Verifikasi</span>
                </a>
            @else
                <p class="px-3 pt-1 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Layanan Warga</p>
                <a href="{{ route('warga.laporan.cepat') }}"
                   class="flex items-center justify-between px-3 py-2 rounded-lg text-sm font-semibold text-teal-800 bg-teal-50/80 hover:bg-teal-100/80 border border-teal-200/70 transition-colors mb-1.5">
                    <span>Laporan Cepat</span>
                    <span class="text-[10px] font-medium px-1.5 py-0.5 rounded bg-white text-teal-700 border border-teal-200">1 Menit</span>
                </a>
                <a href="{{ route('warga.laporan.index') }}"
                   class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('warga.laporan.index') ? 'active' : '' }}">
                    <span>Laporan Saya</span>
                </a>
                <a href="{{ route('warga.laporan.create') }}"
                   class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('warga.laporan.create') ? 'active' : '' }}">
                    <span>Buat Laporan Baru</span>
                </a>
            @endif
        @endauth

        <p class="px-3 pt-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Menu Publik</p>
        <a href="{{ route('home') }}"
           class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('home') ? 'active' : '' }}">
            <span>Beranda</span>
        </a>
        <a href="{{ route('peta.index') }}"
           class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('peta.*') ? 'active' : '' }}">
            <span>Peta Persebaran Masalah</span>
        </a>
        <a href="{{ route('transportasi.index') }}"
           class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('transportasi.*') ? 'active' : '' }}">
            <span>Transportasi Umum</span>
        </a>
        <a href="{{ route('informasi-layanan.index') }}"
           class="sidebar-nav-link flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-slate-700 hover:bg-slate-50 transition-colors {{ request()->routeIs('informasi-layanan.*') ? 'active' : '' }}">
            <span>Panduan Layanan</span>
        </a>

        @guest
            <div class="pt-4 mt-4 border-t border-slate-100 space-y-1.5 px-1">
                <a href="{{ route('login') }}"
                   class="block w-full text-center px-3 py-2 rounded-lg text-sm font-medium text-slate-700 hover:bg-slate-100 border border-slate-200 transition-colors">
                    Masuk Akun
                </a>
                <a href="{{ route('register') }}"
                   class="block w-full text-center px-3 py-2 rounded-lg text-sm font-semibold text-white bg-teal-700 hover:bg-teal-800 transition-colors">
                    Daftar Warga
                </a>
            </div>
        @endguest
    </nav>

    {{-- Footer user info + logout --}}
    @auth
    <div class="px-4 py-3.5 border-t border-slate-100 bg-slate-50/50 flex-shrink-0">
        <div class="flex items-center gap-2.5 mb-2.5">
            <div class="w-8 h-8 rounded-full bg-teal-700 flex items-center justify-center text-white font-semibold text-xs flex-shrink-0">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>
            <div class="overflow-hidden">
                <p class="text-xs font-semibold text-slate-800 truncate">{{ auth()->user()->name }}</p>
                <p class="text-[11px] text-slate-500 truncate">{{ auth()->user()->email }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg text-xs text-red-600 hover:bg-red-50 border border-transparent hover:border-red-100 transition-colors font-medium">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                Keluar
            </button>
        </form>
    </div>
    @endauth
</aside>

{{-- ═══════════════ NAVBAR ═══════════════ --}}
<nav class="app-top-nav fixed top-0 inset-x-0 z-[9900] bg-white/95 backdrop-blur border-b border-slate-200/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">

            {{-- Kiri: Hamburger + Brand + Desktop Links --}}
            <div class="flex items-center gap-6">
                <div class="flex items-center gap-3">
                    <button onclick="toggleSidebar()"
                            class="p-2 -ml-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors focus:outline-none"
                            title="Menu Navigasi"
                            aria-label="Buka menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-teal-700 flex items-center justify-center text-white font-bold text-sm">
                            K
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="font-bold text-lg tracking-tight text-slate-900">KABITA</span>
                            <span class="hidden xl:inline-block text-xs text-slate-400 font-normal border-l border-slate-200 pl-2">
                                Informasi Transformasi & Aspirasi Kab. Bandung
                            </span>
                        </div>
                    </a>
                </div>

                {{-- Desktop Navigation Links --}}
                <div class="hidden md:flex items-center gap-1">
                    <a href="{{ route('home') }}"
                       class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('home') ? 'text-teal-700 bg-teal-50/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        Beranda
                    </a>
                    <a href="{{ route('peta.index') }}"
                       class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('peta.*') ? 'text-teal-700 bg-teal-50/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        Peta Laporan
                    </a>
                    <a href="{{ route('transportasi.index') }}"
                       class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('transportasi.*') ? 'text-teal-700 bg-teal-50/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        Transportasi
                    </a>
                    <a href="{{ route('informasi-layanan.index') }}"
                       class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('informasi-layanan.*') ? 'text-teal-700 bg-teal-50/70' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70' }}">
                        Panduan
                    </a>
                </div>
            </div>

            {{-- Kanan: Laporan Cepat + Auth --}}
            <div class="flex items-center gap-2.5">
                <a href="{{ route('warga.laporan.cepat') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/90 text-xs font-semibold transition-colors">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    <span>Lapor Cepat</span>
                </a>

                @auth
                    {{-- Bell Notifikasi --}}
                    <a href="{{ route('notifikasi.index') }}"
                       class="relative p-2 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                       title="Notifikasi">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                                  d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        @php $nb = auth()->user()->unreadNotifikasisCount(); @endphp
                        @if($nb > 0)
                            <span class="absolute top-1.5 right-1.5 w-4 h-4 bg-red-600 text-white text-[9px] font-bold rounded-full flex items-center justify-center">
                                {{ $nb > 9 ? '9+' : $nb }}
                            </span>
                        @endif
                    </a>

                    {{-- Profil Dropdown --}}
                    <div class="relative" id="profile-dropdown-container">
                        <button onclick="toggleProfileDropdown()"
                                type="button"
                                class="flex items-center gap-2 pl-1.5 pr-2.5 py-1 rounded-lg hover:bg-slate-100 border border-transparent hover:border-slate-200 transition-colors focus:outline-none">
                            <div class="w-7 h-7 rounded-full bg-teal-700 flex items-center justify-center text-white font-semibold text-xs">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </div>
                            <span class="hidden sm:block text-xs font-semibold text-slate-700 max-w-[110px] truncate">
                                {{ explode(' ', auth()->user()->name)[0] }}
                            </span>
                            <svg class="w-3.5 h-3.5 text-slate-400 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        {{-- Dropdown Menu --}}
                        <div id="profile-dropdown"
                             class="hidden absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-slate-200 py-1.5 z-50">
                            <div class="px-4 py-2.5 border-b border-slate-100">
                                <p class="text-xs font-semibold text-slate-800 truncate">{{ auth()->user()->name }}</p>
                                <p class="text-[11px] text-slate-500 truncate">{{ auth()->user()->email }}</p>
                                <span class="inline-block mt-1 text-[10px] font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-700 capitalize">
                                    {{ auth()->user()->role }}
                                </span>
                            </div>
                            <a href="{{ route('profil.edit') }}"
                               class="block px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 transition-colors">
                                Profil Saya
                            </a>
                            <a href="{{ route('notifikasi.index') }}"
                               class="flex items-center justify-between px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 transition-colors">
                                <span>Notifikasi</span>
                                @if($nb > 0)
                                    <span class="bg-red-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ $nb }}</span>
                                @endif
                            </a>
                            @if(auth()->user()->isAdminOrDinas())
                                <a href="{{ route('admin.dashboard') }}"
                                   class="block px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 transition-colors">
                                    Dashboard Admin
                                </a>
                            @else
                                <a href="{{ route('warga.laporan.index') }}"
                                   class="block px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 transition-colors">
                                    Laporan Saya
                                </a>
                            @endif
                            <div class="border-t border-slate-100 my-1"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                        class="w-full text-left px-4 py-2 text-xs text-red-600 hover:bg-red-50 transition-colors font-medium">
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="text-xs font-semibold text-slate-700 hover:text-slate-900 px-3 py-2 rounded-lg hover:bg-slate-100 transition-colors">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="inline-flex items-center px-3.5 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition-colors">
                        Daftar
                    </a>
                @endauth
            </div>
        </div>
    </div>
</nav>

{{-- Flash Messages --}}
@if(session('success') || session('error'))
    <div class="fixed top-20 right-4 z-[9950] max-w-sm" id="flash-msg">
        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-xl shadow-md flex items-center gap-2 text-xs font-medium">
                <span class="text-emerald-600 font-bold">✓</span> {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="bg-red-50 border border-red-200 text-red-900 px-4 py-3 rounded-xl shadow-md flex items-center gap-2 text-xs font-medium">
                <span class="text-red-600 font-bold">✕</span> {{ session('error') }}
            </div>
        @endif
    </div>
    <script>setTimeout(function(){var e=document.getElementById('flash-msg');if(e){e.style.opacity='0';e.style.transition='opacity .4s';setTimeout(function(){e.remove();},400);}},4000);</script>
@endif

<div id="app-content-wrapper" class="min-h-screen flex flex-col">
    <main class="pt-16 flex-1">
        @yield('content')
    </main>

    <footer class="bg-white border-t border-slate-200/80 text-slate-600 py-12 mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8">
                <div class="md:col-span-5">
                    <div class="flex items-center gap-2.5 mb-3">
                        <div class="w-7 h-7 rounded-lg bg-teal-700 flex items-center justify-center text-white font-bold text-xs">K</div>
                        <span class="font-bold text-slate-900 text-base tracking-tight">KABITA</span>
                    </div>
                    <p class="text-xs text-slate-500 leading-relaxed max-w-sm">
                        <strong>Kabupaten Bandung Informasi Transformasi dan Aspirasi</strong> — kanal pelaporan masalah lingkungan, infrastruktur wilayah, dan informasi operasional transportasi umum terpadu.
                    </p>
                </div>
                <div class="md:col-span-4">
                    <h4 class="text-slate-900 text-xs font-bold uppercase tracking-wider mb-3">Tautan Layanan</h4>
                    <ul class="space-y-2 text-xs text-slate-600">
                        <li><a href="{{ route('home') }}" class="hover:text-teal-700 transition-colors">Beranda Utama</a></li>
                        <li><a href="{{ route('peta.index') }}" class="hover:text-teal-700 transition-colors">Peta Persebaran Masalah</a></li>
                        <li><a href="{{ route('transportasi.index') }}" class="hover:text-teal-700 transition-colors">Informasi Transportasi Umum</a></li>
                        <li><a href="{{ route('informasi-layanan.index') }}" class="hover:text-teal-700 transition-colors">Panduan Penggunaan</a></li>
                    </ul>
                </div>
                <div class="md:col-span-3">
                    <h4 class="text-slate-900 text-xs font-bold uppercase tracking-wider mb-3">Sekretariat Layanan</h4>
                    <p class="text-xs text-slate-600">Kabupaten Bandung, Jawa Barat</p>
                    <p class="text-xs text-slate-500 mt-1">layanan@kabita.bandungkab.go.id</p>
                </div>
            </div>
            <div class="border-t border-slate-100 mt-8 pt-6 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-400">
                <span>&copy; {{ date('Y') }} KABITA — Kelompok C PPL SI-48-09.</span>
                <span class="mt-2 sm:mt-0">Sistem Informasi Pelaporan & Transportasi Wilayah</span>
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
    document.body.classList.add('sidebar-open');
    if (overlay && window.innerWidth < 1024) overlay.classList.add('open');
    localStorage.setItem('sigap_sidebar_state', 'open');
    setTimeout(function() {
        window.dispatchEvent(new Event('resize'));
    }, 320);
}

function closeSidebar() {
    if (!sidebar) return;
    sidebar.classList.remove('open');
    document.body.classList.remove('sidebar-open');
    if (overlay) overlay.classList.remove('open');
    localStorage.setItem('sigap_sidebar_state', 'closed');
    setTimeout(function() {
        window.dispatchEvent(new Event('resize'));
    }, 320);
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

document.addEventListener('DOMContentLoaded', function() {
    var savedState = localStorage.getItem('sigap_sidebar_state');
    if (savedState === 'open' && window.innerWidth >= 1024) {
        if (sidebar) sidebar.classList.add('open');
        document.body.classList.add('sidebar-open');
        setTimeout(function() {
            window.dispatchEvent(new Event('resize'));
        }, 200);
    }
});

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

@stack('scripts')
</body>
</html>
