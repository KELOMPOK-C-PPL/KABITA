<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Ditolak | KABITA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#F8FAFC] text-slate-800 flex items-center justify-center p-4" style="font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, sans-serif;">
    @php
        $user = auth()->user();
        $dashboardUrl = route('home');
        $dashboardLabel = 'Kembali ke Beranda';

        if ($user) {
            if ($user->isAdminOrDinas()) {
                $dashboardUrl = route('admin.dashboard');
                $dashboardLabel = $user->isDinas() ? 'Kembali ke Dashboard Dinas' : 'Kembali ke Panel Admin';
            } else {
                $dashboardUrl = route('warga.laporan.index');
                $dashboardLabel = 'Kembali ke Laporan Saya';
            }
        }

        $pesanError = trim($exception?->getMessage() ?? '') !== ''
            ? $exception->getMessage()
            : 'Anda tidak memiliki hak akses untuk membuka halaman atau melakukan tindakan ini.';
    @endphp

    <div class="w-full max-w-md bg-white rounded-3xl border border-slate-200/80 shadow-sm p-7 sm:p-8">
        {{-- Brand KABITA --}}
        <div class="flex items-center justify-center gap-2.5 mb-6">
            <svg class="w-9 h-9 text-[#0057D8]" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect width="32" height="32" rx="9" fill="#0057D8"/>
                <path d="M10 9V23M10 16L18 9M14 13L21 23" stroke="white" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="22" cy="10" r="2.2" fill="#38BDF8"/>
            </svg>
            <span class="font-bold text-xl tracking-tight text-[#0057D8]">Kabita</span>
        </div>

        {{-- Notifikasi Error --}}
        <div role="alert" class="rounded-2xl bg-rose-50 border border-rose-200 p-4 mb-6 flex items-start gap-3">
            <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-sm font-bold text-rose-800">Akses Ditolak</h1>
                <p class="text-sm text-rose-700 mt-1 leading-relaxed">{{ $pesanError }}</p>
            </div>
        </div>

        <p class="text-xs text-slate-500 text-center mb-6 leading-relaxed">
            Halaman yang Anda tuju dibatasi sesuai peran dan wewenang akun pada sistem KABITA.
        </p>

        {{-- Tombol Aksi --}}
        <div class="flex flex-col sm:flex-row gap-2.5">
            <a href="{{ $dashboardUrl }}"
               class="flex-1 text-center px-4 py-2.5 rounded-full bg-[#0057D8] hover:bg-[#0044AA] text-white text-sm font-semibold transition-colors">
                {{ $dashboardLabel }}
            </a>
            <button type="button" onclick="window.history.back()"
                    class="px-4 py-2.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold transition-colors">
                Kembali
            </button>
        </div>
    </div>
</body>
</html>
