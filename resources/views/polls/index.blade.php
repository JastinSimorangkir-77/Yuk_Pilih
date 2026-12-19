@extends('layouts.app')

@section('title', 'Daftar Jajak Pendapat')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-8">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#111827]">Jajak Pendapat</h1>
            <p class="mt-1 text-sm text-[#4B5563]">
                Setiap divisi memiliki bobot maksimal 1 poin per jajak pendapat.
            </p>
        </div>

        @if (auth('web')->user()->isAdmin())
            <a href="{{ route('polls.create') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#0F766E] hover:bg-[#115E59] text-white text-sm font-semibold shadow-sm transition-colors shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                <span>Buat jajak pendapat</span>
            </a>
        @endif
    </div>

    {{-- Filter Tabs & Search --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
        <div class="inline-flex items-center p-1 rounded-lg bg-[#EFEFEF]/80 border border-[#E5E7EB] w-fit">
            @php
                $tabs = [
                    'all' => ['label' => 'Semua', 'count' => $stats['all']],
                    'ongoing' => ['label' => 'Berjalan', 'count' => $stats['ongoing']],
                    'ended' => ['label' => 'Selesai', 'count' => $stats['ended']],
                ];
            @endphp
            @foreach ($tabs as $key => $tab)
                <a
                    href="{{ route('polls.index', array_filter(['status' => $key, 'search' => $search])) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs sm:text-sm font-medium transition-colors {{ $status === $key ? 'bg-white text-[#111827] shadow-xs border border-[#E5E7EB]' : 'text-[#4B5563] hover:text-[#111827]' }}"
                >
                    <span>{{ $tab['label'] }}</span>
                    <span class="tabular-nums text-[11px] px-1.5 py-0.5 rounded-full {{ $status === $key ? 'bg-[#F0FDFA] text-[#0F766E]' : 'bg-[#E5E7EB]/70 text-[#4B5563]' }}">
                        {{ $tab['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('polls.index') }}" class="flex items-center gap-2 w-full sm:w-auto">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative flex-1 sm:w-72">
                <svg class="w-4 h-4 text-[#9CA3AF] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"/>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari judul jajak pendapat..."
                    class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-[#D1D5DB] bg-white text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E] transition-colors"
                >
            </div>
            <button type="submit" class="px-3.5 py-2 rounded-lg text-sm font-medium text-[#374151] bg-white hover:bg-[#F3F4F6] border border-[#D1D5DB] transition-colors cursor-pointer">
                Cari
            </button>
        </form>
    </div>

    {{-- Poll List --}}
    @if ($polls->isEmpty())
        <div class="bg-white border border-[#E5E7EB] rounded-xl p-10 text-center">
            <div class="w-12 h-12 rounded-full bg-[#F3F4F6] text-[#6B7280] flex items-center justify-center mx-auto mb-3">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"/>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-[#111827]">Belum ada jajak pendapat yang sesuai pencarian</h3>
            <p class="mt-1 text-sm text-[#6B7280]">
                @if ($search !== '')
                    Coba gunakan kata kunci lain atau ubah filter status di atas.
                @else
                    Saat ini belum ada jajak pendapat yang tersedia pada kategori ini.
                @endif
            </p>
            @if ($search !== '' || $status !== 'all')
                <a href="{{ route('polls.index') }}" class="inline-flex items-center mt-4 px-3.5 py-2 rounded-lg text-sm font-medium text-[#0F766E] bg-[#F0FDFA] hover:bg-[#CCFBF1] transition-colors">
                    Tampilkan semua jajak pendapat
                </a>
            @endif
        </div>
    @else
        <div class="grid grid-cols-1 gap-4">
            @foreach ($polls as $poll)
                @php
                    $isEnded = $poll->isEnded();
                    $hasVoted = in_array($poll->id, $userVotedPollIds, true);
                    $canSeeCount = auth('web')->user()->isAdmin() || $isEnded || $hasVoted;
                    $deadlineIso = $poll->deadline->copy()->setTimezone('Asia/Jakarta')->toIso8601String();
                    $deadlineLabel = $poll->deadline->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB';
                @endphp
                <a
                    href="{{ route('polls.show', $poll->id) }}"
                    class="group block bg-white border border-[#E5E7EB] hover:border-[#0F766E]/40 rounded-xl p-5 sm:p-6 shadow-xs hover:shadow-sm transition-all"
                >
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                @if ($isEnded)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600 ring-1 ring-slate-200">
                                        Selesai
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                        Berjalan
                                    </span>
                                @endif

                                @if ($hasVoted)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-[#F0FDFA] text-[#0F766E] ring-1 ring-[#99F6E4]">
                                        Sudah memilih
                                    </span>
                                @elseif (! $isEnded && ! auth('web')->user()->isAdmin())
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-800 ring-1 ring-amber-200">
                                        Belum memilih
                                    </span>
                                @endif
                            </div>

                            <h2 class="text-base sm:text-lg font-semibold text-[#111827] group-hover:text-[#0F766E] transition-colors">
                                {{ $poll->title }}
                            </h2>

                            @if ($poll->description)
                                <p class="mt-1 text-sm text-[#4B5563] line-clamp-2">{{ $poll->description }}</p>
                            @endif

                            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-[#6B7280]">
                                <span class="tabular-nums">{{ $poll->choices->count() }} pilihan</span>
                                <span class="text-[#D1D5DB]">•</span>
                                <span class="tabular-nums">Batas: {{ $deadlineLabel }}</span>
                                @if ($canSeeCount)
                                    <span class="text-[#D1D5DB]">•</span>
                                    <span class="tabular-nums font-medium text-[#374151]">
                                        {{ $voteCounts[$poll->id] ?? 0 }} suara masuk
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="flex sm:flex-col items-center sm:items-end justify-between gap-2 shrink-0 sm:min-w-[140px]">
                            @if (! $isEnded)
                                <div
                                    x-data="serverCountdown('{{ $deadlineIso }}', '{{ $serverNow }}')"
                                    class="text-right"
                                >
                                    <span class="block text-[11px] uppercase tracking-wider text-[#6B7280] font-medium">Sisa waktu</span>
                                    <span class="tabular-nums text-sm font-semibold" :class="ended ? 'text-slate-500' : 'text-[#0F766E]'" x-text="display">--</span>
                                </div>
                            @else
                                <span class="text-xs text-[#6B7280] font-medium">Hasil akhir tersedia</span>
                            @endif

                            <span class="inline-flex items-center gap-1 text-xs font-medium text-[#0F766E] group-hover:translate-x-0.5 transition-transform">
                                <span>{{ (! $isEnded && ! $hasVoted && ! auth('web')->user()->isAdmin()) ? 'Beri suara' : 'Lihat detail' }}</span>
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="9 18 15 12 9 6"/>
                                </svg>
                            </span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
