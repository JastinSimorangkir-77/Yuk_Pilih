@extends('layouts.app')

@section('title', 'Masuk')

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
                    Pemungutan suara internal yang adil, anonim, dan terukur.
                </h1>
                <p class="mt-3 text-[15px] leading-relaxed text-[#4B5563]">
                    Dirancang khusus untuk pengambilan keputusan antar divisi dengan sistem bobot setara 1 poin per divisi dan sinkronisasi waktu server WIB.
                </p>
            </div>

            <div class="space-y-3.5 pt-2">
                <div class="flex items-start gap-3">
                    <span class="w-8 h-8 rounded-lg bg-[#F0FDFA] text-[#0F766E] border border-[#CCFBF1] flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-semibold text-[#111827]">Anonimitas terjaga</h3>
                        <p class="text-xs text-[#6B7280] leading-relaxed">Hasil jajak pendapat hanya menampilkan agregat suara per divisi tanpa pernah membocorkan pilihan individu.</p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <span class="w-8 h-8 rounded-lg bg-[#F0FDFA] text-[#0F766E] border border-[#CCFBF1] flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3v18"/>
                            <path d="M5 8h14"/>
                            <path d="M5 8l-2 6h4l-2-6z"/>
                            <path d="M19 8l-2 6h4l-2-6z"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-semibold text-[#111827]">Bobot setara 1 poin per divisi</h3>
                        <p class="text-xs text-[#6B7280] leading-relaxed">Menang mendapat 1 poin penuh, seri dibagi rata antar opsi teratas, dan divisi tanpa suara menyumbang 0 poin.</p>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <span class="w-8 h-8 rounded-lg bg-[#F0FDFA] text-[#0F766E] border border-[#CCFBF1] flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-semibold text-[#111827]">Batas waktu sinkron server</h3>
                        <p class="text-xs text-[#6B7280] leading-relaxed">Seluruh hitung mundur dan validasi pengiriman suara mengacu pada waktu server Asia/Jakarta (WIB).</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column: Login Card --}}
        <div
            class="lg:col-span-6 w-full max-w-[440px] mx-auto"
            x-data="{
                username: @js(old('username', '')),
                password: '',
                showPassword: false,
                submitting: false,
                showDemo: false,
                fillDemo(u, p) {
                    this.username = u;
                    this.password = p;
                }
            }"
        >
            <div class="text-center mb-6 lg:hidden">
                <div class="w-11 h-11 rounded-xl bg-[#0F766E] text-white flex items-center justify-center mx-auto mb-3 shadow-sm">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 12l2 2 4-4"/>
                        <rect x="3" y="4" width="18" height="16" rx="3"/>
                    </svg>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-[#111827]">Masuk ke Yuk_Pilih</h1>
                <p class="mt-1 text-sm text-[#4B5563]">LKS Internal SMK Bina Mandiri Multimedia 2026</p>
            </div>

            <div class="bg-white border border-[#E5E7EB] rounded-2xl shadow-sm p-6 sm:p-8">
                <div class="mb-6 hidden lg:block">
                    <h2 class="text-xl font-bold tracking-tight text-[#111827]">Masuk ke akun Anda</h2>
                    <p class="mt-1 text-sm text-[#4B5563]">Gunakan username dan kata sandi yang terdaftar.</p>
                </div>

                <form method="POST" action="{{ route('login.submit') }}" @submit="submitting = true" class="space-y-4">
                    @csrf

                    <div>
                        <label for="username" class="block text-sm font-medium text-[#111827] mb-1.5">Username</label>
                        <input
                            id="username"
                            name="username"
                            type="text"
                            x-model="username"
                            autocomplete="username"
                            autofocus
                            required
                            placeholder="Contoh: admin atau user_ti1"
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
                                x-model="password"
                                autocomplete="current-password"
                                required
                                placeholder="Masukkan kata sandi"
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

                    <div class="flex items-center justify-between pt-0.5">
                        <label class="inline-flex items-center gap-2 text-xs text-[#4B5563] cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded border-[#D1D5DB] text-[#0F766E] focus:ring-[#0F766E]">
                            <span>Ingat sesi saya</span>
                        </label>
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
                        <span x-text="submitting ? 'Memeriksa akun...' : 'Masuk'">Masuk</span>
                    </button>
                </form>

                {{-- Subtle Collapsible Demo Accounts Helper --}}
                <div class="mt-5 pt-4 border-t border-[#F3F4F6]">
                    <button
                        type="button"
                        @click="showDemo = !showDemo"
                        class="w-full flex items-center justify-between text-xs font-medium text-[#6B7280] hover:text-[#111827] transition-colors cursor-pointer"
                    >
                        <span>Akun pengujian bawaan (klik untuk isi cepat)</span>
                        <svg class="w-3.5 h-3.5 transition-transform" :class="showDemo ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </button>

                    <div x-show="showDemo" x-cloak class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @php
                            $demos = [
                                ['u' => 'admin', 'p' => 'admin123', 'label' => 'Admin (TI)'],
                                ['u' => 'user_pembayaran1', 'p' => 'password123', 'label' => 'Pembayaran'],
                                ['u' => 'user_pengadaan1', 'p' => 'password123', 'label' => 'Pengadaan'],
                                ['u' => 'user_ti1', 'p' => 'password123', 'label' => 'TI 1'],
                                ['u' => 'user_ti2', 'p' => 'password123', 'label' => 'TI 2'],
                                ['u' => 'user_baru', 'p' => '123456', 'label' => 'User Baru (Wajib Ganti)'],
                            ];
                        @endphp
                        @foreach ($demos as $demo)
                            <button
                                type="button"
                                @click="fillDemo('{{ $demo['u'] }}', '{{ $demo['p'] }}')"
                                class="text-left px-2.5 py-2 rounded-lg border border-[#E5E7EB] hover:border-[#0F766E]/40 hover:bg-[#F0FDFA]/60 transition-colors cursor-pointer"
                            >
                                <span class="block text-xs font-semibold text-[#111827]">{{ $demo['u'] }}</span>
                                <span class="block text-[11px] text-[#6B7280]">{{ $demo['label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
