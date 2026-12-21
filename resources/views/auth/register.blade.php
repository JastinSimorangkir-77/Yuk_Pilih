@extends('layouts.app')

@section('title', 'Daftar Akun Baru')

@section('content')
<div class="min-h-[calc(100vh-4rem)] flex items-center justify-center px-4 py-10 sm:py-14">
    <div class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
        {{-- Left Column: Product Showcase --}}
        <div class="lg:col-span-6 space-y-6 hidden lg:block">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-[#0F766E] text-white flex items-center justify-center shadow-sm">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 12l2 2 4-4"/>
                        <rect x="3" y="4" width="18" height="16" rx="3"/>
                    </svg>
                </span>
                <div>
                    <span class="block text-lg font-bold tracking-tight text-[#111827]">Yuk_Pilih</span>
                    <span class="block text-xs text-[#6B7280]">SMK Bina Mandiri Multimedia 2026</span>
                </div>
            </div>

            <div>
                <h1 class="text-3xl font-bold tracking-tight text-[#111827] leading-tight">
                    Daftarkan akun pemilih Anda dalam hitungan detik.
                </h1>
                <p class="mt-3 text-[15px] leading-relaxed text-[#4B5563]">
                    Setelah mendaftar, Anda dapat langsung ikut memberikan suara secara anonim pada seluruh jajak pendapat yang sedang berjalan.
                </p>
            </div>

            <div class="space-y-3.5 pt-2">
                <div class="flex items-start gap-3">
                    <span class="w-8 h-8 rounded-lg bg-[#F0FDFA] text-[#0F766E] border border-[#CCFBF1] flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-semibold text-[#111827]">Aman & rahasia</h3>
                        <p class="text-xs text-[#6B7280] leading-relaxed">Kata sandi dienkripsi dengan bcrypt dan pilihan suara tidak pernah dikaitkan dengan identitas publik.</p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <span class="w-8 h-8 rounded-lg bg-[#F0FDFA] text-[#0F766E] border border-[#CCFBF1] flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-semibold text-[#111827]">Langsung siap digunakan</h3>
                        <p class="text-xs text-[#6B7280] leading-relaxed">Setiap akun baru otomatis terdaftar sebagai pemilih dengan 1 hak suara pada setiap jajak pendapat.</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column: Register Card --}}
        <div
            class="lg:col-span-6 w-full max-w-[440px] mx-auto"
            x-data="{ submitting: false, showPassword: false }"
        >
            <div class="text-center mb-6 lg:hidden">
                <div class="w-11 h-11 rounded-xl bg-[#0F766E] text-white flex items-center justify-center mx-auto mb-3 shadow-sm">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 12l2 2 4-4"/>
                        <rect x="3" y="4" width="18" height="16" rx="3"/>
                    </svg>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-[#111827]">Buat akun baru</h1>
                <p class="mt-1 text-sm text-[#4B5563]">Yuk_Pilih — SMK Bina Mandiri Multimedia 2026</p>
            </div>

            <div class="bg-white border border-[#E5E7EB] rounded-2xl shadow-sm p-6 sm:p-8">
                <div class="mb-6 hidden lg:block">
                    <h2 class="text-xl font-bold tracking-tight text-[#111827]">Buat akun pemilih baru</h2>
                    <p class="mt-1 text-sm text-[#4B5563]">Lengkapi data di bawah untuk mulai berpartisipasi.</p>
                </div>

                <form method="POST" action="{{ route('register.submit') }}" @submit="submitting = true" class="space-y-4">
                    @csrf

                    <div>
                        <label for="name" class="block text-sm font-medium text-[#111827] mb-1.5">Nama lengkap</label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            autocomplete="name"
                            autofocus
                            required
                            placeholder="Contoh: Budi Santoso"
                            class="w-full px-3.5 py-2.5 text-sm rounded-lg border bg-white text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E] transition-colors {{ $errors->has('name') ? 'border-red-400' : 'border-[#D1D5DB]' }}"
                        >
                        @error('name')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="username" class="block text-sm font-medium text-[#111827] mb-1.5">Username</label>
                        <input
                            id="username"
                            name="username"
                            type="text"
                            value="{{ old('username') }}"
                            autocomplete="username"
                            required
                            placeholder="Huruf, angka, tanda _ atau -"
                            class="w-full px-3.5 py-2.5 text-sm rounded-lg border bg-white text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E] transition-colors {{ $errors->has('username') ? 'border-red-400' : 'border-[#D1D5DB]' }}"
                        >
                        @error('username')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-[#111827] mb-1.5">Kata sandi</label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="new-password"
                                required
                                placeholder="Minimal 6 karakter"
                                class="w-full pl-3.5 pr-10 py-2.5 text-sm rounded-lg border bg-white text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E] transition-colors {{ $errors->has('password') ? 'border-red-400' : 'border-[#D1D5DB]' }}"
                            >
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-[#9CA3AF] hover:text-[#4B5563] cursor-pointer"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                            >
                                <svg x-show="!showPassword" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg x-show="showPassword" x-cloak class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                    <line x1="1" y1="1" x2="23" y2="23"/>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-[#111827] mb-1.5">Konfirmasi kata sandi</label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            :type="showPassword ? 'text' : 'password'"
                            autocomplete="new-password"
                            required
                            placeholder="Ulangi kata sandi"
                            class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-[#D1D5DB] bg-white text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E] transition-colors"
                        >
                    </div>

                    <button
                        type="submit"
                        :disabled="submitting"
                        class="w-full mt-2 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#0F766E] hover:bg-[#115E59] disabled:opacity-60 text-white text-sm font-semibold shadow-xs transition-colors cursor-pointer"
                    >
                        <svg x-show="submitting" x-cloak class="animate-spin w-4 h-4" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Membuat akun...' : 'Daftar sekarang'">Daftar sekarang</span>
                    </button>
                </form>

                <div class="mt-5 pt-4 border-t border-[#F3F4F6] text-center text-sm text-[#4B5563]">
                    <span>Sudah punya akun?</span>
                    <a href="{{ route('login') }}" class="font-semibold text-[#0F766E] hover:text-[#115E59] hover:underline ml-1">
                        Masuk di sini
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
