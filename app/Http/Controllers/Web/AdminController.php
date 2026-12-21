<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Division;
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
        $divisionId = $request->query('division_id');

        $query = User::query()->with('division')->withCount('votes');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($divisionId !== null && $divisionId !== '') {
            $query->where('division_id', (int) $divisionId);
        }

        $users = $query->orderBy('role')->orderBy('username')->get();
        $divisions = Division::query()->withCount('users')->orderBy('name')->get();

        return view('admin.users', [
            'users' => $users,
            'divisions' => $divisions,
            'search' => $search,
            'selectedDivisionId' => $divisionId,
        ]);
    }

    public function storeDivision(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:divisions,name'],
        ], [
            'name.required' => 'Nama divisi wajib diisi.',
            'name.unique' => 'Divisi dengan nama tersebut sudah terdaftar.',
        ]);

        Division::create([
            'name' => trim($validated['name']),
        ]);

        return back()->with('success', "Divisi \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:users,username'],
            'name' => ['required', 'string', 'max:120'],
            'division_id' => ['required', 'exists:divisions,id'],
            'role' => ['required', Rule::in(['admin', 'user'])],
            'password' => ['required', 'string', Password::min(6)],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'username.unique' => 'Username sudah digunakan.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'division_id.required' => 'Pilih divisi pengguna.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        User::create([
            'username' => trim($validated['username']),
            'name' => trim($validated['name']),
            'division_id' => (int) $validated['division_id'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'is_default_password' => true,
        ]);

        return back()->with('success', "Akun \"{$validated['username']}\" berhasil ditambahkan dengan status wajib ganti sandi.");
    }

    public function resetUserPassword(User $user): RedirectResponse
    {
        $user->update([
            'password' => Hash::make('123456'),
            'is_default_password' => true,
        ]);

        return back()->with('success', "Kata sandi \"{$user->username}\" direset ke default (123456).");
    }

    public function destroyUser(User $user): RedirectResponse
    {
        if ($user->id === Auth::guard('web')->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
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
            fputcsv($out, ['username', 'name', 'division', 'password', 'role']);
            fputcsv($out, ['user_contoh1', 'Nama Lengkap 1', 'TI', 'password123', 'user']);
            fputcsv($out, ['user_contoh2', 'Nama Lengkap 2', 'Humas', 'password123', 'user']);
            fclose($out);
        }, 'template-impor-pengguna-yuk-pilih.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importUsersCsv(Request $request): RedirectResponse
    {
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

        foreach (['username', 'name', 'division', 'password'] as $required) {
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
            $divisionName = $data['division'];
            $password = $data['password'];
            $role = strtolower($data['role'] ?? 'user');
            if (! in_array($role, ['admin', 'user'], true)) {
                $role = 'user';
            }

            if ($username === '' || $name === '' || $divisionName === '' || $password === '') {
                $skipped++;
                continue;
            }

            $division = Division::firstOrCreate(['name' => $divisionName]);
            $existing = User::where('username', $username)->first();

            if (! $existing) {
                User::create([
                    'username' => $username,
                    'name' => $name,
                    'division_id' => $division->id,
                    'role' => $role,
                    'password' => Hash::make($password),
                    'is_default_password' => true,
                ]);
                $created++;
                continue;
            }

            $needsUpdate = $existing->name !== $name
                || (int) $existing->division_id !== (int) $division->id
                || $existing->role !== $role;

            if ($needsUpdate) {
                $existing->update([
                    'name' => $name,
                    'division_id' => $division->id,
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
