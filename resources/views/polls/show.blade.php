@extends('layouts.app')

@section('title', $poll->title)

@section('content')
@php
    $user = auth('web')->user();
    $isEnded = $poll->isEnded();
    $deadlineIso = $poll->deadline->copy()->setTimezone('Asia/Jakarta')->toIso8601String();
    $deadlineLabel = $poll->deadline->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB';
    $canVote = ! $user->isAdmin() && ! $isEnded && ! $hasVoted;
@endphp

<div
    class="max-w-4xl mx-auto px-4 sm:px-6 py-8"
    x-data="{
        selectedChoiceId: null,
        selectedChoiceLabel: '',
        confirmVoteOpen: false,
        confirmDeleteOpen: false,
        submittingVote: false,
        breakdownOpen: true,
        openVoteModal() {
            if (!this.selectedChoiceId) return;
            this.confirmVoteOpen = true;
        },
        selectChoice(id, label) {
            this.selectedChoiceId = id;
            this.selectedChoiceLabel = label;
        }
    }"
>
    {{-- Back Link & Admin Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <a href="{{ route('polls.index') }}" class="inline-flex items-center gap-1.5 text-sm text-[#4B5563] hover:text-[#111827] transition-colors">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="15 18 9 12 15 6"/>
            </svg>
            <span>Kembali ke daftar</span>
        </a>

        @if ($user->isAdmin())
            <div class="flex items-center gap-2">
                <a
                    href="{{ route('polls.export', $poll->id) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs sm:text-sm font-medium text-[#374151] bg-white hover:bg-[#F3F4F6] border border-[#D1D5DB] transition-colors"
                >
                    <svg class="w-4 h-4 text-[#0F766E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/>
                        <line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    <span>Ekspor CSV</span>
                </a>
                <button
                    type="button"
                    @click="confirmDeleteOpen = true"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs sm:text-sm font-medium text-red-700 bg-white hover:bg-red-50 border border-red-200 transition-colors cursor-pointer"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                    </svg>
                    <span>Hapus</span>
                </button>
            </div>
        @endif
    </div>

    {{-- Poll Header Card --}}
    <div class="bg-white border border-[#E5E7EB] rounded-xl shadow-sm p-6 sm:p-7 mb-6">
        <div class="flex flex-wrap items-center gap-2 mb-3">
            @if ($isEnded)
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600 ring-1 ring-slate-200">
                    Selesai
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                    Sedang berjalan
                </span>
            @endif

            @if ($hasVoted)
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-[#F0FDFA] text-[#0F766E] ring-1 ring-[#99F6E4]">
                    Sudah memilih
                </span>
            @endif
        </div>

        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-[#111827]">{{ $poll->title }}</h1>

        @if ($poll->description)
            <p class="mt-2 text-sm sm:text-[15px] leading-relaxed text-[#4B5563]">{{ $poll->description }}</p>
        @endif

        <div class="mt-5 pt-4 border-t border-[#E5E7EB] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#6B7280]">
                <span class="tabular-nums">Batas waktu: <strong class="font-medium text-[#374151]">{{ $deadlineLabel }}</strong></span>
                <span class="text-[#D1D5DB]">•</span>
                <span>Oleh: {{ $poll->creator->name ?? 'Admin' }}</span>
            </div>

            @if (! $isEnded)
                <div
                    x-data="serverCountdown('{{ $deadlineIso }}', '{{ $serverNow }}')"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-[#F0FDFA] border border-[#CCFBF1] w-fit"
                >
                    <svg class="w-3.5 h-3.5 text-[#0F766E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                    <span class="text-xs text-[#115E59]">Sisa waktu:</span>
                    <span class="tabular-nums text-xs font-semibold text-[#0F766E]" x-text="display">--</span>
                </div>
            @endif
        </div>
    </div>

    {{-- Voting Panel (User who hasn't voted & poll ongoing) --}}
    @if ($canVote)
        <div class="bg-white border border-[#E5E7EB] rounded-xl shadow-sm p-6 sm:p-7 mb-6">
            <h2 class="text-base font-semibold text-[#111827]">Pilih salah satu opsi di bawah</h2>
            <p class="mt-1 text-sm text-[#4B5563]">
                Suara dikirim secara anonim atas nama divisi <strong class="font-medium text-[#111827]">{{ $user->division->name ?? '-' }}</strong> dan tidak dapat diubah setelah dikonfirmasi.
            </p>

            <div class="mt-5 space-y-2.5">
                @foreach ($poll->choices as $choice)
                    <button
                        type="button"
                        @click="selectChoice({{ $choice->id }}, @js($choice->label))"
                        class="w-full text-left flex items-center gap-3.5 p-4 rounded-xl border transition-all cursor-pointer"
                        :class="selectedChoiceId === {{ $choice->id }}
                            ? 'border-[#0F766E] bg-[#F0FDFA] ring-1 ring-[#0F766E]'
                            : 'border-[#E5E7EB] bg-white hover:border-[#9CA3AF] hover:bg-[#F9FAFB]'"
                    >
                        <span
                            class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 transition-colors"
                            :class="selectedChoiceId === {{ $choice->id }} ? 'border-[#0F766E] bg-[#0F766E]' : 'border-[#D1D5DB]'"
                        >
                            <span x-show="selectedChoiceId === {{ $choice->id }}" class="w-2 h-2 rounded-full bg-white"></span>
                        </span>
                        <span class="text-sm font-medium text-[#111827]">{{ $choice->label }}</span>
                    </button>
                @endforeach
            </div>

            @error('choice_id')
                <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
            @enderror

            <div class="mt-6 flex items-center justify-between gap-4">
                <span class="text-xs text-[#6B7280]">Identitas pemilih tidak pernah ditampilkan pada hasil.</span>
                <button
                    type="button"
                    @click="openVoteModal()"
                    :disabled="!selectedChoiceId"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#0F766E] hover:bg-[#115E59] disabled:opacity-40 disabled:cursor-not-allowed text-white text-sm font-semibold shadow-sm transition-colors cursor-pointer"
                >
                    <span>Kirim suara</span>
                </button>
            </div>
        </div>
    @elseif ($hasVoted)
        <div class="bg-[#F0FDFA] border border-[#CCFBF1] rounded-xl px-5 py-4 mb-6 flex items-center gap-3">
            <svg class="w-5 h-5 text-[#0F766E] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                <polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
            <p class="text-sm font-medium text-[#115E59]">
                Anda sudah memberikan suara pada jajak pendapat ini. Berikut adalah rekap sementara/akhir per divisi.
            </p>
        </div>
    @endif

    {{-- Results Section --}}
    @if ($canViewResults && $calculated)
        @php
            $leaders = collect($calculated['results'])->where('is_leading', true)->where('points', '>', 0)->values();
            $totalEligibleMembers = collect($calculated['division_breakdown'])->sum('total_members');
            $participationPct = $totalEligibleMembers > 0
                ? min(100, round(($calculated['total_votes'] / $totalEligibleMembers) * 100, 1))
                : 0;
        @endphp

        @if ($isEnded && $leaders->isNotEmpty())
            <div class="bg-white border border-emerald-200 rounded-xl shadow-xs p-5 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 mb-1.5">
                        {{ $leaders->count() > 1 ? 'Hasil akhir seri' : 'Pemenang akhir' }}
                    </span>
                    <p class="text-base font-bold text-[#111827]">
                        {{ $leaders->pluck('label')->implode(' & ') }}
                    </p>
                </div>
                <div class="sm:text-right shrink-0 tabular-nums">
                    <span class="block text-xs text-[#6B7280]">Perolehan poin</span>
                    <span class="text-xl font-bold text-[#0F766E]">
                        {{ rtrim(rtrim(number_format($leaders->first()['points'], 2, '.', ''), '0'), '.') }} poin
                    </span>
                </div>
            </div>
        @endif

        {{-- Summary Bar Chart --}}
        <div class="bg-white border border-[#E5E7EB] rounded-xl shadow-sm p-6 sm:p-7 mb-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-5">
                <div>
                    <h2 class="text-base font-semibold text-[#111827]">Perbandingan total poin akhir</h2>
                    <p class="mt-0.5 text-xs text-[#6B7280]">
                        Dihitung dari akumulasi poin tiap divisi (maksimal 1 poin per divisi).
                    </p>
                </div>
                <div class="text-xs text-[#4B5563] tabular-nums">
                    <span class="font-semibold text-[#111827]">{{ $calculated['total_votes'] }}</span> suara masuk
                    <span class="mx-1.5 text-[#D1D5DB]">•</span>
                    <span class="font-semibold text-[#111827]">{{ rtrim(rtrim(number_format($calculated['total_points_allocated'], 2, '.', ''), '0'), '.') }}/{{ $calculated['total_divisions'] }}</span> poin divisi teralokasi
                </div>
            </div>

            <div class="space-y-4">
                @foreach ($calculated['results'] as $row)
                    @php
                        $barWidth = $calculated['total_divisions'] > 0
                            ? min(100, round(($row['points'] / $calculated['total_divisions']) * 100, 1))
                            : 0;
                        $pointFormatted = rtrim(rtrim(number_format($row['points'], 2, '.', ''), '0'), '.');
                        if ($pointFormatted === '') $pointFormatted = '0';
                    @endphp
                    <div>
                        <div class="flex items-baseline justify-between gap-3 mb-1.5">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="text-sm font-medium text-[#111827] truncate">{{ $row['label'] }}</span>
                                @if ($row['is_leading'] && $row['points'] > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 shrink-0">
                                        Unggul
                                    </span>
                                @endif
                            </div>
                            <div class="text-right shrink-0 tabular-nums">
                                <span class="text-sm font-semibold text-[#111827]">{{ $pointFormatted }} poin</span>
                                <span class="text-xs text-[#6B7280] ml-1.5">({{ $row['total_votes'] }} suara)</span>
                            </div>
                        </div>
                        <div class="w-full h-3 rounded-full bg-[#F3F4F6] overflow-hidden">
                            <div
                                class="h-full rounded-full transition-all duration-500 {{ ($row['is_leading'] && $row['points'] > 0) ? 'bg-[#0F766E]' : 'bg-[#94A3B8]' }}"
                                style="width: {{ $barWidth }}%"
                            ></div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Participation Pills & Overall Bar --}}
            <div class="mt-6 pt-5 border-t border-[#E5E7EB]">
                <div class="flex items-center justify-between text-xs mb-2">
                    <span class="font-medium text-[#6B7280]">Tingkat partisipasi per divisi</span>
                    <span class="tabular-nums text-[#374151] font-medium">
                        Total: {{ $calculated['total_votes'] }}/{{ $totalEligibleMembers }} pemilih ({{ $participationPct }}%)
                    </span>
                </div>
                <div class="w-full h-2 rounded-full bg-[#F3F4F6] overflow-hidden mb-3">
                    <div class="h-full rounded-full bg-[#0F766E]/80 transition-all duration-500" style="width: {{ $participationPct }}%"></div>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach ($calculated['division_breakdown'] as $div)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium tabular-nums bg-[#F9FAFB] text-[#374151] border border-[#E5E7EB]">
                            <span class="w-1.5 h-1.5 rounded-full {{ $div['total_votes'] > 0 ? 'bg-[#0F766E]' : 'bg-[#9CA3AF]' }}"></span>
                            {{ $div['participation_label'] }}
                        </span>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Division Breakdown Accordion --}}
        <div class="bg-white border border-[#E5E7EB] rounded-xl shadow-sm overflow-hidden">
            <button
                type="button"
                @click="breakdownOpen = !breakdownOpen"
                class="w-full px-6 py-4 flex items-center justify-between text-left hover:bg-[#F9FAFB] transition-colors cursor-pointer"
            >
                <div>
                    <h2 class="text-base font-semibold text-[#111827]">Rincian suara per divisi</h2>
                    <p class="text-xs text-[#6B7280] mt-0.5">Ringkasan agregat tanpa menampilkan identitas pemilih</p>
                </div>
                <svg
                    class="w-5 h-5 text-[#6B7280] transition-transform duration-200"
                    :class="breakdownOpen ? 'rotate-180' : ''"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <polyline points="6 9 12 15 18 9"/>
                </svg>
            </button>

            <div x-show="breakdownOpen" x-transition.opacity.duration.200ms class="border-t border-[#E5E7EB] overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F9FAFB] border-b border-[#E5E7EB] text-xs font-semibold text-[#4B5563]">
                        <tr>
                            <th class="px-5 py-3">Divisi</th>
                            <th class="px-5 py-3">Rincian suara per pilihan</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Kontribusi poin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E7EB]">
                        @foreach ($calculated['division_breakdown'] as $div)
                            @php
                                $badgeClasses = match ($div['status']) {
                                    'Menang' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                    'Seri' => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200',
                                    default => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200',
                                };
                                $contribFormatted = rtrim(rtrim(number_format($div['point_contribution'], 2, '.', ''), '0'), '.');
                                if ($contribFormatted === '') $contribFormatted = '0';
                            @endphp
                            <tr class="hover:bg-[#F9FAFB]/60 transition-colors">
                                <td class="px-5 py-4 align-top">
                                    <span class="font-semibold text-[#111827] block">{{ $div['division_name'] }}</span>
                                    <span class="text-xs text-[#6B7280] tabular-nums">{{ $div['total_votes'] }}/{{ $div['total_members'] }} anggota memilih</span>
                                </td>
                                <td class="px-5 py-4 align-top">
                                    <div class="space-y-1.5">
                                        @foreach ($div['choices'] as $c)
                                            <div class="flex items-center justify-between gap-4 text-xs">
                                                <span class="{{ $c['is_winner'] ? 'font-semibold text-[#111827]' : 'text-[#4B5563]' }}">
                                                    {{ $c['label'] }}
                                                </span>
                                                <span class="tabular-nums shrink-0 {{ $c['is_winner'] ? 'font-semibold text-[#0F766E]' : 'text-[#6B7280]' }}">
                                                    {{ $c['votes'] }} suara
                                                    @if ($c['points'] > 0)
                                                        <span class="text-[#9CA3AF]">•</span> +{{ rtrim(rtrim(number_format($c['points'], 2, '.', ''), '0'), '.') }}
                                                    @endif
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-5 py-4 align-top">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium whitespace-nowrap {{ $badgeClasses }}">
                                        {{ $div['status'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 align-top text-right tabular-nums">
                                    <span class="font-semibold text-[#111827]">{{ $contribFormatted }}</span>
                                    <span class="text-xs text-[#6B7280]">poin{{ $div['status'] === 'Seri' ? ' / opsi seri' : '' }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        {{-- Results Hidden Notice --}}
        <div class="bg-white border border-[#E5E7EB] rounded-xl p-8 text-center">
            <div class="w-11 h-11 rounded-full bg-[#F3F4F6] text-[#6B7280] flex items-center justify-center mx-auto mb-3">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
            </div>
            <h3 class="text-sm font-semibold text-[#111827]">Hasil sementara masih disembunyikan</h3>
            <p class="mt-1 text-sm text-[#6B7280] max-w-md mx-auto">
                Demi menjaga objektivitas pemungutan suara, rincian poin per divisi akan terbuka setelah Anda memberikan suara atau setelah batas waktu berakhir.
            </p>
        </div>
    @endif

    {{-- Confirmation Modal: Vote --}}
    @if ($canVote)
        <div
            x-show="confirmVoteOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#111827]/40 backdrop-blur-[2px]"
            @keydown.escape.window="if (!submittingVote) confirmVoteOpen = false"
        >
            <div
                @click.away="if (!submittingVote) confirmVoteOpen = false"
                class="bg-white rounded-xl border border-[#E5E7EB] shadow-lg max-w-md w-full p-6"
            >
                <h3 class="text-lg font-bold text-[#111827]">Konfirmasi pilihan Anda</h3>
                <p class="mt-2 text-sm text-[#4B5563]">
                    Anda akan memilih opsi berikut:
                </p>
                <div class="mt-3 p-3.5 rounded-lg bg-[#F0FDFA] border border-[#CCFBF1] text-sm font-semibold text-[#115E59]" x-text="selectedChoiceLabel"></div>
                <p class="mt-3 text-xs leading-relaxed text-[#6B7280]">
                    Suara bersifat anonim dan tidak dapat diubah setelah dikirim. Pastikan pilihan Anda sudah tepat.
                </p>

                <form method="POST" action="{{ route('polls.vote', $poll->id) }}" @submit="submittingVote = true" class="mt-6 flex items-center justify-end gap-2.5">
                    @csrf
                    <input type="hidden" name="choice_id" :value="selectedChoiceId">
                    <button
                        type="button"
                        @click="confirmVoteOpen = false"
                        :disabled="submittingVote"
                        class="px-4 py-2 rounded-lg text-sm font-medium text-[#4B5563] hover:bg-[#F3F4F6] border border-[#E5E7EB] transition-colors cursor-pointer disabled:opacity-50"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="submittingVote"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#0F766E] hover:bg-[#115E59] disabled:opacity-60 text-white text-sm font-semibold transition-colors cursor-pointer"
                    >
                        <svg x-show="submittingVote" x-cloak class="animate-spin w-4 h-4" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span x-text="submittingVote ? 'Mengirim suara...' : 'Ya, kirim suara'">Ya, kirim suara</span>
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- Confirmation Modal: Delete Poll (Admin) --}}
    @if ($user->isAdmin())
        <div
            x-show="confirmDeleteOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#111827]/40 backdrop-blur-[2px]"
            @keydown.escape.window="confirmDeleteOpen = false"
        >
            <div
                @click.away="confirmDeleteOpen = false"
                class="bg-white rounded-xl border border-[#E5E7EB] shadow-lg max-w-md w-full p-6"
            >
                <h3 class="text-lg font-bold text-[#111827]">Hapus jajak pendapat?</h3>
                <p class="mt-2 text-sm text-[#4B5563]">
                    Seluruh pilihan dan suara yang masuk pada <strong class="font-medium text-[#111827]">{{ $poll->title }}</strong> akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.
                </p>

                <form method="POST" action="{{ route('polls.destroy', $poll->id) }}" class="mt-6 flex items-center justify-end gap-2.5">
                    @csrf
                    @method('DELETE')
                    <button
                        type="button"
                        @click="confirmDeleteOpen = false"
                        class="px-4 py-2 rounded-lg text-sm font-medium text-[#4B5563] hover:bg-[#F3F4F6] border border-[#E5E7EB] transition-colors cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold transition-colors cursor-pointer"
                    >
                        Hapus permanen
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
