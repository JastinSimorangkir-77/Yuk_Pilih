<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Yuk_Pilih') — Sistem Pemungutan Suara Anonim</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-[#F8F9FA] text-[#111827] flex flex-col">
    @auth('web')
        @php
            $navUser = auth('web')->user();
            $initials = collect(explode(' ', trim($navUser->name)))
                ->filter()
                ->take(2)
                ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
                ->implode('');
            $serverNowHeader = now('Asia/Jakarta')->toIso8601String();
        @endphp
        <header x-data="{ mobileOpen: false, userMenuOpen: false }" class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-[#E5E7EB]">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                {{-- Left: Brand + Desktop Navigation --}}
                <div class="flex items-center gap-6 min-w-0">
                    <a href="{{ route('polls.index') }}" class="flex items-center gap-2.5 group shrink-0">
                        <span class="w-8 h-8 rounded-lg bg-[#0F766E] text-white flex items-center justify-center shadow-xs">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 12l2 2 4-4"/>
                                <rect x="3" y="4" width="18" height="16" rx="3"/>
                            </svg>
                        </span>
                        <div class="leading-tight">
                            <span class="block font-semibold text-[15px] tracking-tight text-[#111827] group-hover:text-[#0F766E] transition-colors">Yuk_Pilih</span>
                            <span class="hidden sm:block text-[11px] text-[#6B7280]">LKS Internal BM3 2026</span>
                        </div>
                    </a>

                    @if (! $navUser->is_default_password)
                        <nav class="hidden md:flex items-center gap-1">
                            <a
                                href="{{ route('polls.index') }}"
                                class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('polls.index', 'polls.show') ? 'bg-[#F0FDFA] text-[#0F766E]' : 'text-[#4B5563] hover:text-[#111827] hover:bg-[#F3F4F6]' }}"
                            >
                                Jajak Pendapat
                            </a>
                            <a
                                href="{{ route('polls.results') }}"
                                class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('polls.results') ? 'bg-[#F0FDFA] text-[#0F766E]' : 'text-[#4B5563] hover:text-[#111827] hover:bg-[#F3F4F6]' }}"
                            >
                                Rekap Hasil
                            </a>
                            @if ($navUser->isAdmin())
                                <a
                                    href="{{ route('admin.users') }}"
                                    class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.*') ? 'bg-[#F0FDFA] text-[#0F766E]' : 'text-[#4B5563] hover:text-[#111827] hover:bg-[#F3F4F6]' }}"
                                >
                                    Pengguna & Divisi
                                </a>
                            @endif
                        </nav>
                    @endif
                </div>

                {{-- Right: Live Server Clock + User Dropdown --}}
                <div class="flex items-center gap-3">
                    <div
                        x-data="serverClock('{{ $serverNowHeader }}')"
                        class="hidden lg:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-[#F9FAFB] border border-[#E5E7EB] text-xs text-[#4B5563] tabular-nums"
                        title="Waktu server tersinkronisasi (Asia/Jakarta)"
                    >
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span x-text="timeText">--:--:-- WIB</span>
                    </div>

                    <div class="relative">
                        <button
                            type="button"
                            @click="userMenuOpen = !userMenuOpen"
                            @click.away="userMenuOpen = false"
                            class="flex items-center gap-2.5 pl-1.5 pr-2.5 py-1 rounded-lg hover:bg-[#F3F4F6] border border-transparent hover:border-[#E5E7EB] transition-colors cursor-pointer"
                        >
                            <span class="w-8 h-8 rounded-full bg-[#115E59] text-white text-xs font-semibold flex items-center justify-center shrink-0">
                                {{ $initials ?: 'U' }}
                            </span>
                            <div class="hidden sm:flex flex-col items-start leading-tight text-left">
                                <span class="text-sm font-medium text-[#111827] max-w-[140px] truncate">{{ $navUser->name }}</span>
                                <span class="text-[11px] text-[#6B7280]">
                                    {{ $navUser->division->name ?? '-' }} • {{ $navUser->isAdmin() ? 'Admin' : 'Pemilih' }}
                                </span>
                            </div>
                            <svg class="w-4 h-4 text-[#9CA3AF]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="6 9 12 15 18 9"/>
                            </svg>
                        </button>

                        <div
                            x-show="userMenuOpen"
                            x-transition.origin.top.right
                            x-cloak
                            class="absolute right-0 mt-2 w-56 rounded-xl bg-white border border-[#E5E7EB] shadow-lg py-1.5 z-40"
                        >
                            <div class="px-3.5 py-2 border-b border-[#F3F4F6]">
                                <p class="text-sm font-semibold text-[#111827] truncate">{{ $navUser->name }}</p>
                                <p class="text-xs text-[#6B7280] truncate">{{ '@' . $navUser->username }} • {{ $navUser->division->name ?? '-' }}</p>
                            </div>

                            @if (! $navUser->is_default_password)
                                <a href="{{ route('profile.show') }}" class="flex items-center gap-2 px-3.5 py-2 text-sm text-[#374151] hover:bg-[#F9FAFB] transition-colors">
                                    <svg class="w-4 h-4 text-[#6B7280]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                        <circle cx="12" cy="7" r="4"/>
                                    </svg>
                                    <span>Profil & Kata Sandi</span>
                                </a>
                            @endif

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2 px-3.5 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors cursor-pointer text-left">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                        <polyline points="16 17 21 12 16 7"/>
                                        <line x1="21" y1="12" x2="9" y2="12"/>
                                    </svg>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </div>
                    </div>

                    @if (! $navUser->is_default_password)
                        <button
                            type="button"
                            @click="mobileOpen = !mobileOpen"
                            class="md:hidden p-2 rounded-lg text-[#4B5563] hover:bg-[#F3F4F6] border border-[#E5E7EB] cursor-pointer"
                            aria-label="Buka menu navigasi"
                        >
                            <svg x-show="!mobileOpen" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="3" y1="12" x2="21" y2="12"/>
                                <line x1="3" y1="6" x2="21" y2="6"/>
                                <line x1="3" y1="18" x2="21" y2="18"/>
                            </svg>
                            <svg x-show="mobileOpen" x-cloak class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="18" y1="6" x2="6" y2="18"/>
                                <line x1="6" y1="6" x2="18" y2="18"/>
                            </svg>
                        </button>
                    @endif
                </div>
            </div>

            {{-- Mobile Nav Drawer --}}
            @if (! $navUser->is_default_password)
                <div x-show="mobileOpen" x-cloak class="md:hidden border-t border-[#E5E7EB] bg-white px-4 py-3 space-y-1">
                    <a href="{{ route('polls.index') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('polls.index', 'polls.show') ? 'bg-[#F0FDFA] text-[#0F766E]' : 'text-[#374151] hover:bg-[#F3F4F6]' }}">
                        Jajak Pendapat
                    </a>
                    <a href="{{ route('polls.results') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('polls.results') ? 'bg-[#F0FDFA] text-[#0F766E]' : 'text-[#374151] hover:bg-[#F3F4F6]' }}">
                        Rekap Hasil
                    </a>
                    @if ($navUser->isAdmin())
                        <a href="{{ route('admin.users') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('admin.*') ? 'bg-[#F0FDFA] text-[#0F766E]' : 'text-[#374151] hover:bg-[#F3F4F6]' }}">
                            Pengguna & Divisi
                        </a>
                        <a href="{{ route('polls.create') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-[#0F766E] hover:bg-[#F0FDFA]">
                            + Buat Jajak Pendapat
                        </a>
                    @endif
                    <a href="{{ route('profile.show') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-[#374151] hover:bg-[#F3F4F6]">
                        Profil & Kata Sandi
                    </a>
                </div>
            @endif
        </header>
    @endauth

    {{-- Toast Notification --}}
    @if (session('success') || session('error') || session('warning'))
        <div
            x-data="{ show: true }"
            x-init="setTimeout(() => show = false, 4500)"
            x-show="show"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-2"
            class="fixed top-20 right-4 z-50 max-w-sm w-full"
            x-cloak
        >
            @php
                $toastType = session('success') ? 'success' : (session('error') ? 'error' : 'warning');
                $toastMessage = session('success') ?? session('error') ?? session('warning');
                $toastClasses = match ($toastType) {
                    'success' => 'bg-white border-emerald-200 text-emerald-900',
                    'error' => 'bg-white border-red-200 text-red-900',
                    default => 'bg-white border-amber-200 text-amber-900',
                };
                $dotClasses = match ($toastType) {
                    'success' => 'bg-emerald-600',
                    'error' => 'bg-red-600',
                    default => 'bg-amber-500',
                };
            @endphp
            <div class="flex items-start gap-3 p-3.5 rounded-xl border shadow-sm {{ $toastClasses }}">
                <span class="w-2 h-2 rounded-full mt-1.5 shrink-0 {{ $dotClasses }}"></span>
                <p class="text-sm font-medium leading-snug flex-1">{{ $toastMessage }}</p>
                <button @click="show = false" class="text-[#9CA3AF] hover:text-[#4B5563] text-lg leading-none cursor-pointer">&times;</button>
            </div>
        </div>
    @endif

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="border-t border-[#E5E7EB] bg-white mt-12">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-[#6B7280]">
            <span>Yuk_Pilih — Sistem Pemungutan Suara Anonim Berbasis Divisi</span>
            <span class="tabular-nums">SMK Bina Mandiri Multimedia 2026 • Waktu Server WIB (Asia/Jakarta)</span>
        </div>
    </footer>
</body>
</html>
