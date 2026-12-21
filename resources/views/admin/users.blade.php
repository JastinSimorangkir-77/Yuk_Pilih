@extends('layouts.app')

@section('title', 'Pengguna & Divisi')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8" x-data="{ showAddUser: {{ $errors->hasAny(['username', 'name', 'division_id', 'password']) ? 'true' : 'false' }}, showAddDivision: {{ $errors->has('name') && ! $errors->has('username') ? 'true' : 'false' }}, showImportCsv: {{ $errors->has('csv_file') ? 'true' : 'false' }} }">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#111827]">Pengguna & Divisi</h1>
            <p class="mt-1 text-sm text-[#4B5563]">
                Kelola daftar divisi serta akun pemilih untuk sistem pemungutan suara Yuk_Pilih.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="showImportCsv = !showImportCsv; showAddDivision = false; showAddUser = false"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-sm font-medium text-[#0F766E] bg-[#F0FDFA] hover:bg-[#CCFBF1] border border-[#CCFBF1] transition-colors cursor-pointer"
            >
                Impor CSV
            </button>
            <button
                type="button"
                @click="showAddDivision = !showAddDivision; showAddUser = false; showImportCsv = false"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-sm font-medium text-[#374151] bg-white hover:bg-[#F3F4F6] border border-[#D1D5DB] transition-colors cursor-pointer"
            >
                + Divisi baru
            </button>
            <button
                type="button"
                @click="showAddUser = !showAddUser; showAddDivision = false; showImportCsv = false"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-semibold text-white bg-[#0F766E] hover:bg-[#115E59] shadow-xs transition-colors cursor-pointer"
            >
                + Tambah pengguna
            </button>
        </div>
    </div>

    {{-- Form: Import Users CSV --}}
    <div x-show="showImportCsv" x-cloak class="bg-white border border-[#E5E7EB] rounded-xl shadow-xs p-5 sm:p-6 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2 mb-3">
            <div>
                <h2 class="text-sm font-semibold text-[#111827]">Impor Pengguna dari File CSV</h2>
                <p class="text-xs text-[#6B7280] mt-0.5">
                    Proses bersifat idempoten (aman diunggah ulang tanpa membuat duplikat). Kolom wajib: <code class="text-[#111827]">username, name, division, password</code> (opsional: <code class="text-[#111827]">role</code>).
                </p>
            </div>
            <a href="{{ route('admin.users.template') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-[#0F766E] hover:text-[#115E59] shrink-0">
                Unduh template CSV
            </a>
        </div>

        <form method="POST" action="{{ route('admin.users.import') }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
            @csrf
            <div class="flex-1 w-full">
                <input
                    type="file"
                    name="csv_file"
                    accept=".csv,.txt"
                    required
                    class="block w-full text-sm text-[#4B5563] file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#F0FDFA] file:text-[#0F766E] hover:file:bg-[#CCFBF1] border border-[#D1D5DB] rounded-lg cursor-pointer"
                >
                @error('csv_file')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="submit" class="px-4 py-2 rounded-lg text-sm font-semibold text-white bg-[#0F766E] hover:bg-[#115E59] cursor-pointer">Unggah & Impor</button>
                <button type="button" @click="showImportCsv = false" class="px-3.5 py-2 rounded-lg text-sm font-medium text-[#4B5563] hover:bg-[#F3F4F6] border border-[#E5E7EB] cursor-pointer">Batal</button>
            </div>
        </form>
    </div>

    {{-- Form: Add Division --}}
    <div x-show="showAddDivision" x-cloak class="bg-white border border-[#E5E7EB] rounded-xl shadow-xs p-5 mb-6">
        <h2 class="text-sm font-semibold text-[#111827] mb-3">Tambah divisi baru</h2>
        <form method="POST" action="{{ route('admin.divisions.store') }}" class="flex flex-col sm:flex-row gap-3">
            @csrf
            <div class="flex-1">
                <input
                    type="text"
                    name="name"
                    required
                    placeholder="Contoh: Humas, Keuangan, Multimedia"
                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-[#D1D5DB] bg-white text-[#111827] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]"
                >
                @error('name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 rounded-lg text-sm font-semibold text-white bg-[#0F766E] hover:bg-[#115E59] cursor-pointer">Simpan</button>
                <button type="button" @click="showAddDivision = false" class="px-3.5 py-2 rounded-lg text-sm font-medium text-[#4B5563] hover:bg-[#F3F4F6] border border-[#E5E7EB] cursor-pointer">Batal</button>
            </div>
        </form>
    </div>

    {{-- Form: Add User --}}
    <div x-show="showAddUser" x-cloak class="bg-white border border-[#E5E7EB] rounded-xl shadow-xs p-5 sm:p-6 mb-6">
        <h2 class="text-sm font-semibold text-[#111827] mb-1">Tambah akun pengguna baru</h2>
        <p class="text-xs text-[#6B7280] mb-4">Akun baru otomatis ditandai wajib mengganti kata sandi saat pertama kali masuk.</p>

        <form method="POST" action="{{ route('admin.users.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-[#374151] mb-1">Username</label>
                <input type="text" name="username" value="{{ old('username') }}" required placeholder="contoh: user_humas1" class="w-full px-3 py-2 text-sm rounded-lg border border-[#D1D5DB] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]">
                @error('username') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-[#374151] mb-1">Nama lengkap</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Nama pengguna" class="w-full px-3 py-2 text-sm rounded-lg border border-[#D1D5DB] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]">
                @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-[#374151] mb-1">Divisi</label>
                <select name="division_id" required class="w-full px-3 py-2 text-sm rounded-lg border border-[#D1D5DB] bg-white focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]">
                    @foreach ($divisions as $div)
                        <option value="{{ $div->id }}" @selected(old('division_id') == $div->id)>{{ $div->name }}</option>
                    @endforeach
                </select>
                @error('division_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-[#374151] mb-1">Peran</label>
                <select name="role" required class="w-full px-3 py-2 text-sm rounded-lg border border-[#D1D5DB] bg-white focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]">
                    <option value="user" @selected(old('role') === 'user')>Pemilih (User)</option>
                    <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-[#374151] mb-1">Kata sandi awal</label>
                <input type="text" name="password" value="{{ old('password', '123456') }}" required class="w-full px-3 py-2 text-sm rounded-lg border border-[#D1D5DB] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]">
                @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="px-4 py-2 rounded-lg text-sm font-semibold text-white bg-[#0F766E] hover:bg-[#115E59] cursor-pointer">Simpan akun</button>
                <button type="button" @click="showAddUser = false" class="px-3.5 py-2 rounded-lg text-sm font-medium text-[#4B5563] hover:bg-[#F3F4F6] border border-[#E5E7EB] cursor-pointer">Batal</button>
            </div>
        </form>
    </div>

    {{-- Division Summary Pills --}}
    <div class="flex flex-wrap gap-2 mb-5">
        <a href="{{ route('admin.users', array_filter(['search' => $search])) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium border transition-colors {{ !$selectedDivisionId ? 'bg-[#F0FDFA] text-[#0F766E] border-[#CCFBF1]' : 'bg-white text-[#4B5563] border-[#E5E7EB] hover:bg-[#F9FAFB]' }}">
            <span>Semua Divisi</span>
            <span class="tabular-nums text-[11px]">({{ $divisions->sum('users_count') }})</span>
        </a>
        @foreach ($divisions as $div)
            <a href="{{ route('admin.users', array_filter(['division_id' => $div->id, 'search' => $search])) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium border transition-colors {{ (string) $selectedDivisionId === (string) $div->id ? 'bg-[#F0FDFA] text-[#0F766E] border-[#CCFBF1]' : 'bg-white text-[#4B5563] border-[#E5E7EB] hover:bg-[#F9FAFB]' }}">
                <span>{{ $div->name }}</span>
                <span class="tabular-nums text-[11px]">({{ $div->users_count }})</span>
            </a>
        @endforeach
    </div>

    {{-- Search + Users Table --}}
    <div class="bg-white border border-[#E5E7EB] rounded-xl shadow-xs overflow-hidden">
        <div class="p-4 border-b border-[#E5E7EB] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <span class="text-sm font-semibold text-[#111827] tabular-nums">{{ $users->count() }} akun ditemukan</span>
            <form method="GET" action="{{ route('admin.users') }}" class="flex items-center gap-2">
                @if ($selectedDivisionId)
                    <input type="hidden" name="division_id" value="{{ $selectedDivisionId }}">
                @endif
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari nama atau username..."
                    class="px-3 py-1.5 text-sm rounded-lg border border-[#D1D5DB] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]"
                >
                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-medium bg-[#F9FAFB] hover:bg-[#F3F4F6] border border-[#D1D5DB] text-[#374151] cursor-pointer">Cari</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F9FAFB] border-b border-[#E5E7EB] text-xs font-semibold text-[#4B5563]">
                    <tr>
                        <th class="px-5 py-3">Pengguna</th>
                        <th class="px-5 py-3">Divisi</th>
                        <th class="px-5 py-3">Peran</th>
                        <th class="px-5 py-3">Status Sandi</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse ($users as $u)
                        <tr class="hover:bg-[#F9FAFB]/60 transition-colors">
                            <td class="px-5 py-3.5">
                                <span class="block font-medium text-[#111827]">{{ $u->name }}</span>
                                <span class="block text-xs text-[#6B7280]">{{ '@' . $u->username }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-[#374151]">{{ $u->division->name ?? '-' }}</td>
                            <td class="px-5 py-3.5">
                                @if ($u->isAdmin())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-[#F0FDFA] text-[#0F766E] ring-1 ring-[#CCFBF1]">Admin</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600 ring-1 ring-slate-200">Pemilih</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($u->is_default_password)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-800 ring-1 ring-amber-200">Default (Wajib Ganti)</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">Aktif</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <form method="POST" action="{{ route('admin.users.reset', $u->id) }}" onsubmit="return confirm('Reset kata sandi {{ $u->username }} ke default (123456)?')">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-md text-xs font-medium text-[#374151] hover:bg-[#F3F4F6] border border-[#E5E7EB] cursor-pointer">
                                            Reset sandi
                                        </button>
                                    </form>
                                    @if ($u->id !== auth('web')->id())
                                        <form method="POST" action="{{ route('admin.users.destroy', $u->id) }}" onsubmit="return confirm('Hapus akun {{ $u->username }} secara permanen?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-md text-xs font-medium text-red-600 hover:bg-red-50 border border-red-200 cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-sm text-[#6B7280]">Tidak ada pengguna yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
