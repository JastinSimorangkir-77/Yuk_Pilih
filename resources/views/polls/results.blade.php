@extends('layouts.app')

@section('title', 'Rekap Hasil')

@section('content')
@php
    $user = auth('web')->user();
@endphp

<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#111827]">Rekap Hasil Jajak Pendapat</h1>
            <p class="mt-1 text-sm text-[#4B5563]">
                Ringkasan poin akhir dan tingkat partisipasi seluruh jajak pendapat yang dapat Anda akses.
            </p>
        </div>
        <a href="{{ route('polls.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#0F766E] hover:text-[#115E59]">
            <span>Kembali ke daftar</span>
        </a>
    </div>

    <div class="space-y-5">
        @forelse ($items as $item)
            @php
                $poll = $item['poll'];
                $canView = $item['can_view'];
                $calculated = $item['calculated'];
                $isEnded = $poll->isEnded();
            @endphp
            <div class="bg-white border border-[#E5E7EB] rounded-xl shadow-xs p-6">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 mb-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                            @if ($isEnded)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600 ring-1 ring-slate-200">Selesai</span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>Berjalan
                                </span>
                            @endif
                            <span class="text-xs text-[#6B7280] tabular-nums">
                                Batas: {{ $poll->deadline->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                            </span>
                        </div>
                        <h2 class="text-lg font-semibold text-[#111827]">{{ $poll->title }}</h2>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @if ($user->isAdmin())
                            <a href="{{ route('polls.export', $poll->id) }}" class="px-3 py-1.5 rounded-lg text-xs font-medium text-[#374151] bg-white hover:bg-[#F3F4F6] border border-[#D1D5DB] transition-colors">
                                Ekspor CSV
                            </a>
                        @endif
                        <a href="{{ route('polls.show', $poll->id) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-[#0F766E] bg-[#F0FDFA] hover:bg-[#CCFBF1] transition-colors">
                            Rincian lengkap
                        </a>
                    </div>
                </div>

                @if ($canView && $calculated)
                    <div class="space-y-3 pt-3 border-t border-[#F3F4F6]">
                        @foreach ($calculated['results'] as $row)
                            @php
                                $barWidth = $calculated['total_divisions'] > 0
                                    ? min(100, round(($row['points'] / $calculated['total_divisions']) * 100, 1))
                                    : 0;
                                $pointFormatted = rtrim(rtrim(number_format($row['points'], 2, '.', ''), '0'), '.');
                                if ($pointFormatted === '') $pointFormatted = '0';
                            @endphp
                            <div>
                                <div class="flex items-baseline justify-between gap-2 text-sm mb-1">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="font-medium text-[#111827] truncate">{{ $row['label'] }}</span>
                                        @if ($row['is_leading'] && $row['points'] > 0)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">Unggul</span>
                                        @endif
                                    </div>
                                    <span class="tabular-nums text-xs text-[#4B5563] shrink-0">
                                        <strong class="text-[#111827]">{{ $pointFormatted }} poin</strong> ({{ $row['total_votes'] }} suara)
                                    </span>
                                </div>
                                <div class="w-full h-2.5 rounded-full bg-[#F3F4F6] overflow-hidden">
                                    <div class="h-full rounded-full {{ ($row['is_leading'] && $row['points'] > 0) ? 'bg-[#0F766E]' : 'bg-[#94A3B8]' }}" style="width: {{ $barWidth }}%"></div>
                                </div>
                            </div>
                        @endforeach

                        <div class="pt-2 flex flex-wrap items-center gap-2">
                            @foreach ($calculated['division_breakdown'] as $div)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium tabular-nums bg-[#F9FAFB] text-[#374151] border border-[#E5E7EB]">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $div['total_votes'] > 0 ? 'bg-[#0F766E]' : 'bg-[#9CA3AF]' }}"></span>
                                    {{ $div['participation_label'] }} • {{ $div['status'] }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="pt-3 border-t border-[#F3F4F6] text-sm text-[#6B7280]">
                        Hasil sementara masih disembunyikan hingga Anda memberikan suara atau batas waktu berakhir.
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white border border-[#E5E7EB] rounded-xl p-10 text-center text-sm text-[#6B7280]">
                Belum ada jajak pendapat untuk ditampilkan.
            </div>
        @endforelse
    </div>
</div>
@endsection
