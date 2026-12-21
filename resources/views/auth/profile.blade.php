@extends('layouts.app')

@section('title', 'Profil & Kata Sandi')

@section('content')
@php
    $plainPassword = $user->getRevealablePassword();
@endphp
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-8">
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-[#111827]">Profil & Kata Sandi</h1>
        <p class="mt-1 text-sm text-[#4B5563]">Informasi akun dan pengaturan keamanan Anda.</p>
    </div>

    <div class="grid grid-cols-1 gap-6">
        <div class="bg-white border border-[#E5E7EB] rounded-xl shadow-xs p-6">
            <h2 class="text-base font-semibold text-[#111827] mb-4">Informasi Akun</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-xs text-[#6B7280]">Nama lengkap</dt>
                    <dd class="mt-0.5 font-medium text-[#111827]">{{ $user->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#6B7280]">Username</dt>
                    <dd class="mt-0.5 font-medium text-[#111827]">{{ '@' . $user->username }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#6B7280]">Peran</dt>
                    <dd class="mt-0.5 font-medium text-[#111827]">{{ $user->roleLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#6B7280]">Partisipasi jajak pendapat</dt>
                    <dd class="mt-0.5 font-medium text-[#0F766E] tabular-nums">{{ $participatedCount }} suara telah dikirim (anonim)</dd>
                </div>
                <div class="sm:col-span-2 pt-3 border-t border-[#F3F4F6]" x-data="{ showPwd: false }">
                    <dt class="text-xs text-[#6B7280] mb-1.5">Kata sandi akun saat ini</dt>
                    @if ($plainPassword !== null)
                        <div class="flex items-center gap-2 max-w-sm">
                            <input
                                :type="showPwd ? 'text' : 'password'"
                                value="{{ $plainPassword }}"
                                readonly
                                class="flex-1 px-3 py-2 text-sm font-mono rounded-lg border border-[#D1D5DB] bg-[#F9FAFB] text-[#111827] focus:outline-none"
                            >
                            <button
                                type="button"
                                @click="showPwd = !showPwd"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-medium text-[#374151] bg-white hover:bg-[#F3F4F6] border border-[#D1D5DB] transition-colors cursor-pointer shrink-0"
                            >
                                <span x-text="showPwd ? 'Sembunyikan' : 'Lihat'">Lihat</span>
                            </button>
                        </div>
                        <p class="mt-1.5 text-[11px] text-[#6B7280]">Jangan bagikan kata sandi ini kepada orang lain. Data tersimpan terenkripsi.</p>
                    @else
                        <p class="text-xs text-[#6B7280]">Kata sandi lama belum tersedia untuk ditampilkan. Silakan perbarui kata sandi Anda di bawah agar dapat dilihat kembali.</p>
                    @endif
                </div>
            </dl>
        </div>

        <div class="bg-white border border-[#E5E7EB] rounded-xl shadow-xs p-6">
            <h2 class="text-base font-semibold text-[#111827] mb-1">Ubah Kata Sandi</h2>
            <p class="text-xs text-[#6B7280] mb-5">Gunakan kata sandi yang unik minimal 6 karakter.</p>

            <form method="POST" action="{{ route('profile.password') }}" class="space-y-4 max-w-md">
                @csrf
                <div>
                    <label for="current_password" class="block text-sm font-medium text-[#111827] mb-1.5">Kata sandi saat ini</label>
                    <input id="current_password" name="current_password" type="password" required class="w-full px-3.5 py-2 text-sm rounded-lg border border-[#D1D5DB] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]">
                    @error('current_password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="new_password" class="block text-sm font-medium text-[#111827] mb-1.5">Kata sandi baru</label>
                    <input id="new_password" name="new_password" type="password" required class="w-full px-3.5 py-2 text-sm rounded-lg border border-[#D1D5DB] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]">
                    @error('new_password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="new_password_confirmation" class="block text-sm font-medium text-[#111827] mb-1.5">Konfirmasi kata sandi baru</label>
                    <input id="new_password_confirmation" name="new_password_confirmation" type="password" required class="w-full px-3.5 py-2 text-sm rounded-lg border border-[#D1D5DB] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]">
                </div>

                <button type="submit" class="px-5 py-2.5 rounded-lg bg-[#0F766E] hover:bg-[#115E59] text-white text-sm font-semibold shadow-xs transition-colors cursor-pointer">
                    Perbarui kata sandi
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
