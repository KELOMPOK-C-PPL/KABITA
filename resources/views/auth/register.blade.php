@extends('layouts.app')

@section('title', 'Daftar')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-[#F8F8FF] via-white to-[#EEF2FF] flex items-center justify-center px-4 py-20">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-3xl p-8 border border-slate-200/80 shadow-xs">
            <div class="text-center mb-7">
                <svg class="w-11 h-11 text-[#0057D8] mx-auto mb-3" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect width="32" height="32" rx="9" fill="#0057D8"/>
                    <path d="M10 9V23M10 16L18 9M14 13L21 23" stroke="white" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="22" cy="10" r="2.2" fill="#38BDF8"/>
                </svg>
                <h1 class="text-xl font-bold text-slate-900">Registrasi Akun Warga</h1>
                <p class="text-slate-500 text-xs mt-1">KABITA · Kabupaten Bandung Informasi Transformasi dan Aspirasi</p>
            </div>

            @if($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-800 text-sm px-4 py-3.5 rounded-2xl mb-6 shadow-sm">
                    <div class="flex items-center gap-2 font-semibold text-red-700 mb-2">
                        <svg class="w-5 h-5 flex-shrink-0 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                        <span>Periksa kembali data Anda:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-1 text-xs text-red-700 pl-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" class="space-y-5" novalidate>
                @csrf
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-1.5">Nama</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required
                           class="w-full px-4 py-3 rounded-xl border {{ $errors->has('name') ? 'border-red-400 bg-red-50/40 text-red-900 focus:ring-red-200 focus:border-red-500' : 'border-gray-200 bg-gray-50 focus:ring-[#6C3DE6]/30 focus:border-[#6C3DE6]' }} focus:outline-none focus:ring-2 transition-all text-sm"
                           placeholder="Nama Anda">
                    @error('name')
                        <p class="text-xs text-red-600 mt-1.5 font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1.5">Alamat Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required
                           class="w-full px-4 py-3 rounded-xl border {{ $errors->has('email') ? 'border-red-400 bg-red-50/40 text-red-900 focus:ring-red-200 focus:border-red-500' : 'border-gray-200 bg-gray-50 focus:ring-[#6C3DE6]/30 focus:border-[#6C3DE6]' }} focus:outline-none focus:ring-2 transition-all text-sm"
                           placeholder="nama@email.com">
                    @error('email')
                        <p class="text-xs text-red-600 mt-1.5 font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1.5">Password</label>
                    <input type="password" id="password" name="password" required
                           class="w-full px-4 py-3 rounded-xl border {{ $errors->has('password') ? 'border-red-400 bg-red-50/40 text-red-900 focus:ring-red-200 focus:border-red-500' : 'border-gray-200 bg-gray-50 focus:ring-[#6C3DE6]/30 focus:border-[#6C3DE6]' }} focus:outline-none focus:ring-2 transition-all text-sm"
                           placeholder="Minimal 8 karakter">
                    @error('password')
                        <p class="text-xs text-red-600 mt-1.5 font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1.5">Konfirmasi Password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required
                           class="w-full px-4 py-3 rounded-xl border {{ $errors->has('password_confirmation') ? 'border-red-400 bg-red-50/40 text-red-900 focus:ring-red-200 focus:border-red-500' : 'border-gray-200 bg-gray-50 focus:ring-[#6C3DE6]/30 focus:border-[#6C3DE6]' }} focus:outline-none focus:ring-2 transition-all text-sm"
                           placeholder="Ulangi password di atas">
                    @error('password_confirmation')
                        <p class="text-xs text-red-600 mt-1.5 font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <button type="submit"
                        class="w-full py-2.5 rounded-full bg-[#0057D8] hover:bg-[#0044AA] text-white font-semibold transition-colors text-sm">
                    Daftar Sekarang
                </button>
            </form>

            <p class="text-center text-xs text-slate-500 mt-6">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="text-[#0057D8] font-semibold hover:underline">Masuk di sini</a>
            </p>
        </div>
    </div>
</div>
@endsection
