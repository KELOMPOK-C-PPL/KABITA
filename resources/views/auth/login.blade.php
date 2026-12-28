@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-[#F8F8FF] via-white to-[#EEF2FF] flex items-center justify-center px-4 py-20">
    <div class="w-full max-w-md">
        {{-- Card --}}
        <div class="bg-white rounded-3xl p-8 border border-slate-200/80 shadow-xs">
            <div class="text-center mb-7">
                <svg class="w-11 h-11 text-[#0057D8] mx-auto mb-3" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect width="32" height="32" rx="9" fill="#0057D8"/>
                    <path d="M10 9V23M10 16L18 9M14 13L21 23" stroke="white" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="22" cy="10" r="2.2" fill="#38BDF8"/>
                </svg>
                <h1 class="text-xl font-bold text-slate-900">Masuk ke Akun KABITA</h1>
                <p class="text-slate-500 text-xs mt-1">Kabupaten Bandung Informasi Transformasi dan Aspirasi</p>
            </div>

            @if($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-800 text-sm px-4 py-3.5 rounded-2xl mb-6 shadow-sm flex items-start gap-2.5">
                    <svg class="w-5 h-5 flex-shrink-0 text-red-500 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        <p class="font-semibold text-red-700">{{ $errors->first() }}</p>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-5" novalidate>
                @csrf
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1.5">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                           class="w-full px-4 py-3 rounded-xl border {{ $errors->has('email') ? 'border-red-400 bg-red-50/40 text-red-900 focus:ring-red-200 focus:border-red-500' : 'border-gray-200 bg-gray-50 focus:ring-[#6C3DE6]/30 focus:border-[#6C3DE6]' }} focus:outline-none focus:ring-2 transition-all text-sm"
                           placeholder="email@contoh.com">
                    @error('email')
                        <p class="text-xs text-red-600 mt-1.5 font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1.5">Password</label>
                    <div class="relative">
                    <input type="password" id="password" name="password" required autocomplete="current-password"
                           class="w-full px-4 pr-12 py-3 rounded-xl border {{ $errors->has('password') ? 'border-red-400 bg-red-50/40 text-red-900 focus:ring-red-200 focus:border-red-500' : 'border-gray-200 bg-gray-50 focus:ring-[#6C3DE6]/30 focus:border-[#6C3DE6]' }} focus:outline-none focus:ring-2 transition-all text-sm"
                           placeholder="••••••••">
                        <button type="button" id="password-toggle"
                                class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 hover:text-[#0057D8] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0057D8] focus-visible:ring-offset-1 rounded-r-xl transition-colors"
                                aria-label="Tampilkan password" aria-pressed="false" title="Tampilkan password">
                            <svg id="password-eye" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2.036 12.322a1.012 1.012 0 0 1 0-.644C3.423 7.51 7.36 4.5 12 4.5s8.577 3.01 9.964 7.178a1.012 1.012 0 0 1 0 .644C20.577 16.49 16.64 19.5 12 19.5s-8.577-3.01-9.964-7.178Z" />
                                <path d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <svg id="password-eye-off" class="hidden w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m3 3 18 18" />
                                <path d="M10.584 10.587a2 2 0 0 0 2.83 2.83" />
                                <path d="M9.363 5.365A9.466 9.466 0 0 1 12 4.5c4.64 0 8.577 3.01 9.964 7.178a1.012 1.012 0 0 1 0 .644 10.784 10.784 0 0 1-3.008 4.043" />
                                <path d="M6.228 6.228A10.766 10.766 0 0 0 2.036 11.678a1.012 1.012 0 0 0 0 .644C3.423 16.49 7.36 19.5 12 19.5a9.46 9.46 0 0 0 2.637-.365" />
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-xs text-red-600 mt-1.5 font-medium flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-gray-300 text-[#6C3DE6]">
                        Ingat saya
                    </label>
                </div>
                <button type="submit"
                        class="w-full py-2.5 rounded-full bg-[#0057D8] hover:bg-[#0044AA] text-white font-semibold transition-colors text-sm">
                    Masuk
                </button>
            </form>

            <p class="text-center text-xs text-slate-500 mt-6">
                Belum punya akun?
                <a href="{{ route('register') }}" class="text-[#0057D8] font-semibold hover:underline">Daftar sekarang</a>
            </p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('password-toggle');
        const passwordEye = document.getElementById('password-eye');
        const passwordEyeOff = document.getElementById('password-eye-off');

        if (!passwordInput || !passwordToggle || !passwordEye || !passwordEyeOff) return;

        passwordToggle.addEventListener('click', function () {
            const isVisible = passwordInput.type === 'text';

            passwordInput.type = isVisible ? 'password' : 'text';
            passwordEye.classList.toggle('hidden', !isVisible);
            passwordEyeOff.classList.toggle('hidden', isVisible);
            passwordToggle.setAttribute('aria-pressed', String(!isVisible));
            passwordToggle.setAttribute('aria-label', isVisible ? 'Tampilkan password' : 'Sembunyikan password');
            passwordToggle.setAttribute('title', isVisible ? 'Tampilkan password' : 'Sembunyikan password');
        });
    });
</script>
@endpush
