@extends('layouts.app')

@section('title', 'Ganti Kata Sandi Wajib')

@section('content')
<div class="min-h-[calc(100vh-9rem)] flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-[460px]">
        <div class="bg-white border border-[#E5E7EB] rounded-xl shadow-sm p-6 sm:p-8">
            <div class="mb-6">
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-800 ring-1 ring-amber-200 mb-3">
                    Tindakan wajib
                </span>
                <h1 class="text-xl font-bold tracking-tight text-[#111827]">Ganti kata sandi default</h1>
                <p class="mt-1.5 text-sm text-[#4B5563]">
                    Akun <span class="font-medium text-[#111827]">{{ auth('web')->user()->username }}</span> masih menggunakan kata sandi bawaan. Silakan buat kata sandi baru sebelum mengakses jajak pendapat.
                </p>
            </div>

            <form method="POST" action="{{ route('password.force.update') }}" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-4">
                @csrf

                <div>
                    <label for="current_password" class="block text-sm font-medium text-[#111827] mb-1.5">Kata sandi saat ini</label>
                    <input
                        id="current_password"
                        name="current_password"
                        type="password"
                        required
                        autofocus
                        placeholder="Masukkan kata sandi bawaan"
                        class="w-full px-3.5 py-2.5 text-sm rounded-lg border bg-white text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E] transition-colors {{ $errors->has('current_password') ? 'border-red-400' : 'border-[#D1D5DB]' }}"
                    >
                    @error('current_password')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="new_password" class="block text-sm font-medium text-[#111827] mb-1.5">Kata sandi baru</label>
                    <input
                        id="new_password"
                        name="new_password"
                        type="password"
                        required
                        placeholder="Minimal 6 karakter"
                        class="w-full px-3.5 py-2.5 text-sm rounded-lg border bg-white text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E] transition-colors {{ $errors->has('new_password') ? 'border-red-400' : 'border-[#D1D5DB]' }}"
                    >
                    @error('new_password')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="new_password_confirmation" class="block text-sm font-medium text-[#111827] mb-1.5">Konfirmasi kata sandi baru</label>
                    <input
                        id="new_password_confirmation"
                        name="new_password_confirmation"
                        type="password"
                        required
                        placeholder="Ulangi kata sandi baru"
                        class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-[#D1D5DB] bg-white text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E] transition-colors"
                    >
                </div>

                <button
                    type="submit"
                    :disabled="submitting"
                    class="w-full mt-2 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#0F766E] hover:bg-[#115E59] disabled:opacity-60 text-white text-sm font-semibold transition-colors cursor-pointer"
                >
                    <span x-text="submitting ? 'Menyimpan...' : 'Simpan kata sandi baru'">Simpan kata sandi baru</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
