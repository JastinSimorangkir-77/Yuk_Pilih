@extends('layouts.app')

@section('title', 'Kelola Pengguna')

@section('content')
@php
    $actor = auth('web')->user();
@endphp
<div
    class="max-w-6xl mx-auto px-4 sm:px-6 py-8"
    x-data="{
        showAddUser: {{ $errors->hasAny(['username', 'name', 'password', 'role']) ? 'true' : 'false' }},
        showImportCsv: {{ $errors->has('csv_file') ? 'true' : 'false' }},
        editOpen: false,
        editUser: { id: null, name: '', username: '', role: 'user', isSuperAdmin: false, action: '' },
        showEditPassword: false,
        openEdit(user) {
            this.editUser = {
                id: user.id,
                name: user.name,
                username: user.username,
                role: user.role,
                isSuperAdmin: user.is_super_admin,
                action: user.action,
            };
            this.showEditPassword = false;
            this.editOpen = true;
        }
    }"
>
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#111827]">Kelola Pengguna</h1>
            <p class="mt-1 text-sm text-[#4B5563]">
                @if ($actor->isSuperAdmin())
                    Sebagai Super Admin, Anda dapat menambah, mengedit username/kata sandi, dan mengelola akun <strong class="text-[#111827]">Admin</strong> maupun <strong class="text-[#111827]">Pemilih</strong>.
                @else
                    Tambahkan dan kelola akun pemilih. Pengelolaan akun Admin hanya dapat dilakukan oleh <strong class="text-[#111827]">Super Admin</strong>.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="showImportCsv = !showImportCsv; showAddUser = false"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-sm font-medium text-[#0F766E] bg-[#F0FDFA] hover:bg-[#CCFBF1] border border-[#CCFBF1] transition-colors cursor-pointer"
            >
                Impor CSV
            </button>
            <button
                type="button"
                @click="showAddUser = !showAddUser; showImportCsv = false"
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
                    Proses bersifat idempoten (aman diunggah ulang tanpa duplikat). Kolom wajib: <code class="text-[#111827]">username, name, password</code> (opsional: <code class="text-[#111827]">role</code>).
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

    {{-- Form: Add User --}}
    <div x-show="showAddUser" x-cloak class="bg-white border border-[#E5E7EB] rounded-xl shadow-xs p-5 sm:p-6 mb-6">
        <h2 class="text-sm font-semibold text-[#111827] mb-1">Tambah akun pengguna baru</h2>
        <p class="text-xs text-[#6B7280] mb-4">Akun baru otomatis ditandai wajib mengganti kata sandi saat pertama kali masuk.</p>

        <form method="POST" action="{{ route('admin.users.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-[#374151] mb-1">Username</label>
                <input type="text" name="username" value="{{ old('username') }}" required placeholder="contoh: pemilih_1" class="w-full px-3 py-2 text-sm rounded-lg border border-[#D1D5DB] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]">
                @error('username') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-[#374151] mb-1">Nama lengkap</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Nama pengguna" class="w-full px-3 py-2 text-sm rounded-lg border border-[#D1D5DB] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]">
                @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-[#374151] mb-1">Peran</label>
                <select name="role" required class="w-full px-3 py-2 text-sm rounded-lg border border-[#D1D5DB] bg-white focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]">
                    <option value="user" @selected(old('role', 'user') === 'user')>Pemilih (User)</option>
                    @if ($actor->isSuperAdmin())
                        <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
                    @endif
                </select>
                @error('role') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-[#374151] mb-1">Kata sandi awal</label>
                <input type="text" name="password" value="{{ old('password', '123456') }}" required class="w-full px-3 py-2 text-sm rounded-lg border border-[#D1D5DB] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]">
                @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2 lg:col-span-4 flex items-center justify-end gap-2 pt-2 border-t border-[#F3F4F6]">
                <button type="button" @click="showAddUser = false" class="px-3.5 py-2 rounded-lg text-sm font-medium text-[#4B5563] hover:bg-[#F3F4F6] border border-[#E5E7EB] cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg text-sm font-semibold text-white bg-[#0F766E] hover:bg-[#115E59] cursor-pointer">Simpan akun</button>
            </div>
        </form>
    </div>

    {{-- Role Filter Pills --}}
    <div class="flex flex-wrap gap-2 mb-5">
        <a href="{{ route('admin.users', array_filter(['search' => $search])) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium border transition-colors {{ !$roleFilter ? 'bg-[#F0FDFA] text-[#0F766E] border-[#CCFBF1]' : 'bg-white text-[#4B5563] border-[#E5E7EB] hover:bg-[#F9FAFB]' }}">
            <span>Semua</span>
            <span class="tabular-nums text-[11px]">({{ $counts['all'] }})</span>
        </a>
        <a href="{{ route('admin.users', array_filter(['role' => 'user', 'search' => $search])) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium border transition-colors {{ $roleFilter === 'user' ? 'bg-[#F0FDFA] text-[#0F766E] border-[#CCFBF1]' : 'bg-white text-[#4B5563] border-[#E5E7EB] hover:bg-[#F9FAFB]' }}">
            <span>Pemilih</span>
            <span class="tabular-nums text-[11px]">({{ $counts['user'] }})</span>
        </a>
        <a href="{{ route('admin.users', array_filter(['role' => 'admin', 'search' => $search])) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium border transition-colors {{ $roleFilter === 'admin' ? 'bg-[#F0FDFA] text-[#0F766E] border-[#CCFBF1]' : 'bg-white text-[#4B5563] border-[#E5E7EB] hover:bg-[#F9FAFB]' }}">
            <span>Admin</span>
            <span class="tabular-nums text-[11px]">({{ $counts['admin'] }})</span>
        </a>
        <a href="{{ route('admin.users', array_filter(['role' => 'super_admin', 'search' => $search])) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium border transition-colors {{ $roleFilter === 'super_admin' ? 'bg-[#F0FDFA] text-[#0F766E] border-[#CCFBF1]' : 'bg-white text-[#4B5563] border-[#E5E7EB] hover:bg-[#F9FAFB]' }}">
            <span>Super Admin</span>
            <span class="tabular-nums text-[11px]">({{ $counts['super_admin'] }})</span>
        </a>
    </div>

    {{-- Search + Users Table --}}
    <div class="bg-white border border-[#E5E7EB] rounded-xl shadow-xs overflow-hidden">
        <div class="p-4 border-b border-[#E5E7EB] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <span class="text-sm font-semibold text-[#111827] tabular-nums">{{ $users->count() }} akun ditemukan</span>
            <form method="GET" action="{{ route('admin.users') }}" class="flex items-center gap-2">
                @if ($roleFilter)
                    <input type="hidden" name="role" value="{{ $roleFilter }}">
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
                        <th class="px-5 py-3">Peran</th>
                        <th class="px-5 py-3">Status Sandi</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse ($users as $u)
                        @php
                            $canEditTarget = $actor->isSuperAdmin() || (! $u->isSuperAdmin() && ! $u->isAdmin());
                            $canDeleteTarget = $u->id !== $actor->id && ! $u->isSuperAdmin() && (! $u->isAdmin() || $actor->isSuperAdmin());
                            $editPayload = [
                                'id' => $u->id,
                                'name' => $u->name,
                                'username' => $u->username,
                                'role' => $u->role,
                                'is_super_admin' => $u->isSuperAdmin(),
                                'action' => route('admin.users.update', $u->id),
                            ];
                        @endphp
                        <tr class="hover:bg-[#F9FAFB]/60 transition-colors">
                            <td class="px-5 py-3.5">
                                <span class="block font-medium text-[#111827]">{{ $u->name }}</span>
                                <span class="block text-xs text-[#6B7280]">{{ '@' . $u->username }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($u->isSuperAdmin())
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-900 text-white">Super Admin</span>
                                @elseif ($u->isAdmin())
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-[#F0FDFA] text-[#0F766E] ring-1 ring-[#CCFBF1]">Admin</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600 ring-1 ring-slate-200">Pemilih</span>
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
                                @if ($canEditTarget)
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="openEdit(@js($editPayload))"
                                            class="px-2.5 py-1 rounded-md text-xs font-medium text-[#0F766E] bg-[#F0FDFA] hover:bg-[#CCFBF1] border border-[#CCFBF1] cursor-pointer"
                                        >
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.users.reset', $u->id) }}" onsubmit="return confirm('Reset kata sandi {{ $u->username }} ke default (123456)?')">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-md text-xs font-medium text-[#374151] hover:bg-[#F3F4F6] border border-[#E5E7EB] cursor-pointer">
                                                Reset sandi
                                            </button>
                                        </form>
                                        @if ($canDeleteTarget)
                                            <form method="POST" action="{{ route('admin.users.destroy', $u->id) }}" onsubmit="return confirm('Hapus akun {{ $u->username }} secara permanen?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded-md text-xs font-medium text-red-600 hover:bg-red-50 border border-red-200 cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-[#9CA3AF]">Terproteksi</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-sm text-[#6B7280]">Tidak ada pengguna yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal: Edit User (including Super Admin editing Admin username & password) --}}
    <div
        x-show="editOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#111827]/40 backdrop-blur-[2px]"
        @keydown.escape.window="editOpen = false"
    >
        <div
            @click.away="editOpen = false"
            class="bg-white rounded-xl border border-[#E5E7EB] shadow-lg max-w-md w-full p-6"
        >
            <h3 class="text-lg font-bold text-[#111827]">Edit akun pengguna</h3>
            <p class="mt-1 text-xs text-[#6B7280]">Ubah nama, username, peran, atau kosongkan kata sandi jika tidak ingin menggantinya.</p>

            <form method="POST" :action="editUser.action" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-medium text-[#374151] mb-1">Nama lengkap</label>
                    <input type="text" name="name" x-model="editUser.name" required class="w-full px-3 py-2 text-sm rounded-lg border border-[#D1D5DB] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]">
                </div>

                <div>
                    <label class="block text-xs font-medium text-[#374151] mb-1">Username</label>
                    <input type="text" name="username" x-model="editUser.username" required class="w-full px-3 py-2 text-sm rounded-lg border border-[#D1D5DB] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]">
                </div>

                <div>
                    <label class="block text-xs font-medium text-[#374151] mb-1">Peran</label>
                    <template x-if="editUser.isSuperAdmin">
                        <div>
                            <input type="hidden" name="role" value="super_admin">
                            <input type="text" value="Super Admin" disabled class="w-full px-3 py-2 text-sm rounded-lg border border-[#E5E7EB] bg-[#F9FAFB] text-[#6B7280]">
                        </div>
                    </template>
                    <template x-if="!editUser.isSuperAdmin">
                        <select name="role" x-model="editUser.role" required class="w-full px-3 py-2 text-sm rounded-lg border border-[#D1D5DB] bg-white focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]">
                            <option value="user">Pemilih (User)</option>
                            @if ($actor->isSuperAdmin())
                                <option value="admin">Administrator</option>
                            @endif
                        </select>
                    </template>
                </div>

                <div>
                    <label class="block text-xs font-medium text-[#374151] mb-1">Kata sandi baru <span class="text-[#9CA3AF] font-normal">(opsional)</span></label>
                    <div class="flex items-center gap-2">
                        <input
                            :type="showEditPassword ? 'text' : 'password'"
                            name="password"
                            placeholder="Kosongkan jika tidak diubah"
                            class="flex-1 px-3 py-2 text-sm rounded-lg border border-[#D1D5DB] focus:outline-none focus:ring-2 focus:ring-[#0F766E]/20 focus:border-[#0F766E]"
                        >
                        <button
                            type="button"
                            @click="showEditPassword = !showEditPassword"
                            class="px-2.5 py-2 rounded-lg text-xs font-medium text-[#4B5563] border border-[#D1D5DB] hover:bg-[#F3F4F6] cursor-pointer"
                            x-text="showEditPassword ? 'Tutup' : 'Lihat'"
                        >Lihat</button>
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-[#F3F4F6]">
                    <button type="button" @click="editOpen = false" class="px-4 py-2 rounded-lg text-sm font-medium text-[#4B5563] hover:bg-[#F3F4F6] border border-[#E5E7EB] cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-semibold text-white bg-[#0F766E] hover:bg-[#115E59] cursor-pointer">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
