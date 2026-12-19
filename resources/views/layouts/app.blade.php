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
        <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-[#E5E7EB]">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <a href="{{ route('polls.index') }}" class="flex items-center gap-2.5 group">
                    <span class="w-8 h-8 rounded-lg bg-[#0F766E] text-white flex items-center justify-center shrink-0">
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

                <div class="flex items-center gap-3 sm:gap-4">
                    <div class="hidden sm:flex flex-col items-end leading-tight">
                        <span class="text-sm font-medium text-[#111827]">{{ auth('web')->user()->name }}</span>
                        <span class="text-xs text-[#6B7280]">
                            {{ auth('web')->user()->division->name ?? '-' }}
                            <span class="mx-1 text-[#D1D5DB]">•</span>
                            <span class="{{ auth('web')->user()->isAdmin() ? 'text-[#0F766E] font-medium' : '' }}">
                                {{ auth('web')->user()->isAdmin() ? 'Admin' : 'Pemilih' }}
                            </span>
                        </span>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-sm font-medium text-[#4B5563] hover:text-[#111827] hover:bg-[#F3F4F6] border border-[#E5E7EB] transition-colors cursor-pointer">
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
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-[#6B7280]">
            <span>Yuk_Pilih — Sistem Pemungutan Suara Anonim Berbasis Divisi</span>
            <span class="tabular-nums">SMK Bina Mandiri Multimedia 2026 • Waktu Server WIB (Asia/Jakarta)</span>
        </div>
    </footer>
</body>
</html>
