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
}
