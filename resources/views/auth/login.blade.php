@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="min-h-[calc(100vh-5rem)] flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-[420px]">
        <div class="text-center mb-8">
            <div class="w-11 h-11 rounded-xl bg-[#0F766E] text-white flex items-center justify-center mx-auto mb-4 shadow-sm">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 12l2 2 4-4"/>
                    <rect x="3" y="4" width="18" height="16" rx="3"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-[#111827]">Masuk ke Yuk_Pilih</h1>
            <p class="mt-1.5 text-sm text-[#4B5563]">
                Pemungutan suara anonim berbasis divisi untuk LKS Internal SMK Bina Mandiri Multimedia 2026.
            </p>
        </div>

        <div class="bg-white border border-[#E5E7EB] rounded-xl shadow-sm p-6 sm:p-7">
            <form method="POST" action="{{ route('login.submit') }}" x-data="{ submitting: false }" @submit="submitting = true" class="space-y-4">
                @csrf

                <div>
                    <label for="username" class="block text-sm font-medium text-[#111827] mb-1.5">Username</label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        value="{{ old('username') }}"
                        autocomplete="username"
                        autofocus
                        required
                        placeholder="Masukkan username Anda"
                        class="w-full px-3.5 py-2.5 text-sm rounded-lg border bg-white text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E] transition-colors {{ $errors->has('username') ? 'border-red-400' : 'border-[#D1D5DB]' }}"
                    >
                    @error('username')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-[#111827] mb-1.5">Kata sandi</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                        placeholder="Masukkan kata sandi"
                        class="w-full px-3.5 py-2.5 text-sm rounded-lg border bg-white text-[#111827] placeholder-[#9CA3AF] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E] transition-colors {{ $errors->has('password') ? 'border-red-400' : 'border-[#D1D5DB]' }}"
                    >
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
                    class="w-full mt-2 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#0F766E] hover:bg-[#115E59] disabled:opacity-60 text-white text-sm font-semibold transition-colors cursor-pointer"
                >
                    <svg x-show="submitting" x-cloak class="animate-spin w-4 h-4" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span x-text="submitting ? 'Memeriksa akun...' : 'Masuk'">Masuk</span>
                </button>
            </form>
        </div>

        <p class="text-center text-xs text-[#6B7280] mt-6">
            Suara Anda dijaga kerahasiaannya dan hanya dihitung dalam agregat per divisi.
        </p>
    </div>
</div>
@endsection
