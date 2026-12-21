<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function users(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $roleFilter = trim((string) $request->query('role', ''));

        $query = User::query()->withCount('votes');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if (in_array($roleFilter, ['super_admin', 'admin', 'user'], true)) {
            $query->where('role', $roleFilter);
        }

        $users = $query
            ->orderByRaw("CASE role WHEN 'super_admin' THEN 1 WHEN 'admin' THEN 2 ELSE 3 END")
            ->orderBy('username')
            ->get();

        $counts = [
            'all' => User::count(),
            'super_admin' => User::where('role', 'super_admin')->count(),
            'admin' => User::where('role', 'admin')->count(),
            'user' => User::where('role', 'user')->count(),
        ];

        return view('admin.users', [
            'users' => $users,
            'search' => $search,
            'roleFilter' => $roleFilter,
            'counts' => $counts,
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::guard('web')->user();

        $allowedRoles = $actor->isSuperAdmin()
            ? ['user', 'admin']
            : ['user'];

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:users,username'],
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', Rule::in($allowedRoles)],
            'password' => ['required', 'string', Password::min(6)],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'username.unique' => 'Username sudah digunakan.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'role.in' => 'Hanya Super Admin yang dapat menambahkan akun Admin.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        User::create([
            'username' => trim($validated['username']),
            'name' => trim($validated['name']),
            'division_id' => null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'is_default_password' => true,
        ]);

        $label = $validated['role'] === 'admin' ? 'Admin' : 'Pemilih';

        return back()->with('success', "Akun {$label} \"{$validated['username']}\" berhasil ditambahkan (wajib ganti sandi saat login pertama).");
    }

    public function resetUserPassword(User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::guard('web')->user();

        if ($user->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            return back()->with('error', 'Anda tidak memiliki izin untuk mereset kata sandi Super Admin.');
        }

        if ($user->isAdmin() && ! $actor->isSuperAdmin()) {
            return back()->with('error', 'Hanya Super Admin yang dapat mereset kata sandi akun Admin.');
        }

        $user->update([
            'password' => Hash::make('123456'),
            'is_default_password' => true,
        ]);

        return back()->with('success', "Kata sandi \"{$user->username}\" direset ke default (123456).");
    }

    public function destroyUser(User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::guard('web')->user();

        if ($user->id === $actor->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Akun Super Admin tidak dapat dihapus.');
        }

        if ($user->isAdmin() && ! $actor->isSuperAdmin()) {
            return back()->with('error', 'Hanya Super Admin yang dapat menghapus akun Admin.');
        }

        $username = $user->username;
        $user->delete();

        return back()->with('success', "Akun \"{$username}\" berhasil dihapus.");
    }

    public function downloadCsvTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['username', 'name', 'password', 'role']);
            fputcsv($out, ['pemilih_contoh1', 'Nama Lengkap 1', 'password123', 'user']);
            fputcsv($out, ['pemilih_contoh2', 'Nama Lengkap 2', 'password123', 'user']);
            fclose($out);
        }, 'template-impor-pengguna-yuk-pilih.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importUsersCsv(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = Auth::guard('web')->user();

        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'csv_file.required' => 'Pilih file CSV terlebih dahulu.',
            'csv_file.mimes' => 'File harus berformat .csv atau .txt.',
            'csv_file.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        $path = $request->file('csv_file')->getRealPath();
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return back()->with('error', 'Gagal membaca file CSV yang diunggah.');
        }

        $rawHeader = fgetcsv($handle);
        if (! is_array($rawHeader) || empty($rawHeader)) {
            fclose($handle);

            return back()->with('error', 'Header CSV kosong atau tidak valid.');
        }

        $header = array_map(function ($col) {
            $col = preg_replace('/^\xEF\xBB\xBF/', '', (string) $col);

            return strtolower(trim($col));
        }, $rawHeader);

        foreach (['username', 'name', 'password'] as $required) {
            if (! in_array($required, $header, true)) {
                fclose($handle);

                return back()->with('error', "Kolom wajib tidak ditemukan pada CSV: {$required}.");
            }
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if ($row === [null] || count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            if (count($row) !== count($header)) {
                $skipped++;
                continue;
            }

            $data = array_combine($header, array_map(fn ($v) => trim((string) $v), $row));
            $username = $data['username'];
            $name = $data['name'];
            $password = $data['password'];
            $role = strtolower($data['role'] ?? 'user');

            // Only super_admin may import admin accounts; never allow importing super_admin
            if ($role === 'admin' && $actor->isSuperAdmin()) {
                $role = 'admin';
            } else {
                $role = 'user';
            }

            if ($username === '' || $name === '' || $password === '') {
                $skipped++;
                continue;
            }

            $existing = User::where('username', $username)->first();

            if (! $existing) {
                User::create([
                    'username' => $username,
                    'name' => $name,
                    'division_id' => null,
                    'role' => $role,
                    'password' => Hash::make($password),
                    'is_default_password' => true,
                ]);
                $created++;
                continue;
            }

            // Never downgrade super_admin or let non-super_admin touch admin accounts
            if ($existing->isSuperAdmin() || ($existing->isAdmin() && ! $actor->isSuperAdmin())) {
                $skipped++;
                continue;
            }

            $needsUpdate = $existing->name !== $name || $existing->role !== $role;

            if ($needsUpdate) {
                $existing->update([
                    'name' => $name,
                    'role' => $role,
                ]);
                $updated++;
            } else {
                $skipped++;
            }
        }

        fclose($handle);

        return back()->with('success', "Impor CSV selesai: {$created} akun baru, {$updated} diperbarui, {$skipped} dilewati.");
    }
}
