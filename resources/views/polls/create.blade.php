@extends('layouts.app')

@section('title', 'Buat Jajak Pendapat')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-8">
    <a href="{{ route('polls.index') }}" class="inline-flex items-center gap-1.5 text-sm text-[#4B5563] hover:text-[#111827] mb-5 transition-colors">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="15 18 9 12 15 6"/>
        </svg>
        <span>Kembali ke daftar</span>
    </a>

    <div class="bg-white border border-[#E5E7EB] rounded-xl shadow-sm p-6 sm:p-8">
        <div class="mb-6">
            <h1 class="text-xl font-bold tracking-tight text-[#111827]">Buat jajak pendapat baru</h1>
            <p class="mt-1 text-sm text-[#4B5563]">
                Tambahkan minimal 2 pilihan dan tentukan batas waktu dalam zona waktu WIB (Asia/Jakarta).
            </p>
        </div>

        @php
            $initialChoices = old('choices', ['', '']);
            if (!is_array($initialChoices) || count($initialChoices) < 2) {
                $initialChoices = ['', ''];
            }
        @endphp

        <form
            method="POST"
            action="{{ route('polls.store') }}"
            x-data="{
                choices: @js(array_values($initialChoices)),
                submitting: false,
                addChoice() {
                    this.choices.push('');
                },
                removeChoice(idx) {
                    if (this.choices.length > 2) {
                        this.choices.splice(idx, 1);
                    }
                }
            }"
            @submit="submitting = true"
            class="space-y-5"
        >
            @csrf

            <div>
                <label for="title" class="block text-sm font-medium text-[#111827] mb-1.5">Judul jajak pendapat</label>
                <input
                    id="title"
                    name="title"
                    type="text"
                    value="{{ old('title') }}"
                    required
                    placeholder="Contoh: Penentuan Jadwal Gladi Bersih LKS 2026"
                    class="w-full px-3.5 py-2.5 text-sm rounded-lg border bg-white text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E] transition-colors {{ $errors->has('title') ? 'border-red-400' : 'border-[#D1D5DB]' }}"
                >
                @error('title')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-[#111827] mb-1.5">
                    Deskripsi <span class="text-[#9CA3AF] font-normal">(opsional)</span>
                </label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    placeholder="Berikan konteks singkat agar pemilih memahami tujuan jajak pendapat ini."
                    class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-[#D1D5DB] bg-white text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E] transition-colors"
                >{{ old('description') }}</textarea>
                @error('description')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="deadline" class="block text-sm font-medium text-[#111827] mb-1.5">Batas waktu (WIB)</label>
                <input
                    id="deadline"
                    name="deadline"
                    type="datetime-local"
                    value="{{ old('deadline', $defaultDeadline) }}"
                    required
                    class="w-full sm:w-auto px-3.5 py-2.5 text-sm tabular-nums rounded-lg border bg-white text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E] transition-colors {{ $errors->has('deadline') ? 'border-red-400' : 'border-[#D1D5DB]' }}"
                >
                @error('deadline')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-sm font-medium text-[#111827]">Pilihan jawaban</label>
                    <button
                        type="button"
                        @click="addChoice()"
                        class="inline-flex items-center gap-1 text-xs font-medium text-[#0F766E] hover:text-[#115E59] cursor-pointer"
                    >
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"/>
                            <line x1="5" y1="12" x2="19" y2="12"/>
                        </svg>
                        <span>Tambah pilihan</span>
                    </button>
                </div>

                <div class="space-y-2.5">
                    <template x-for="(choice, index) in choices" :key="index">
                        <div class="flex items-center gap-2">
                            <span class="w-6 text-xs tabular-nums font-medium text-[#6B7280] text-center shrink-0" x-text="index + 1 + '.'"></span>
                            <input
                                type="text"
                                name="choices[]"
                                x-model="choices[index]"
                                required
                                :placeholder="'Pilihan ' + (index + 1)"
                                class="flex-1 px-3.5 py-2 text-sm rounded-lg border border-[#D1D5DB] bg-white text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E] transition-colors"
                            >
                            <button
                                type="button"
                                @click="removeChoice(index)"
                                :disabled="choices.length <= 2"
                                class="p-2 rounded-lg text-[#9CA3AF] hover:text-red-600 hover:bg-red-50 disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:text-[#9CA3AF] transition-colors cursor-pointer"
                                title="Hapus pilihan"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="3 6 5 6 21 6"/>
                                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                </svg>
                            </button>
                        </div>
                    </template>
                </div>

                @error('choices')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
                @error('choices.*')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-4 border-t border-[#E5E7EB] flex items-center justify-end gap-3">
                <a href="{{ route('polls.index') }}" class="px-4 py-2 rounded-lg text-sm font-medium text-[#4B5563] hover:text-[#111827] hover:bg-[#F3F4F6] border border-[#E5E7EB] transition-colors">
                    Batal
                </a>
                <button
                    type="submit"
                    :disabled="submitting"
                    class="inline-flex items-center gap-2 px-5 py-2 rounded-lg bg-[#0F766E] hover:bg-[#115E59] disabled:opacity-60 text-white text-sm font-semibold shadow-sm transition-colors cursor-pointer"
                >
                    <span x-text="submitting ? 'Menyimpan...' : 'Publikasikan'">Publikasikan</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
