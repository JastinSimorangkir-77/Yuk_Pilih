<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (! $token = auth('api')->attempt($credentials)) {
            return response()->json([
                'message' => 'Username atau kata sandi tidak sesuai.',
            ], 401);
        }

        /** @var User $user */
        $user = auth('api')->user();
        $user->load('division:id,name');

        return response()->json([
            'message' => 'Login berhasil.',
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
            'user' => $this->formatUser($user),
        ]);
    }

    public function me(): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $user->load('division:id,name');

        return response()->json([
            'user' => $this->formatUser($user),
            'server_now' => now('Asia/Jakarta')->toIso8601String(),
        ]);
    }

    public function logout(): JsonResponse
    {
        try {
            $token = JWTAuth::getToken();
            if ($token) {
                JWTAuth::invalidate($token);
            }
            auth('api')->logout();
        } catch (JWTException) {
            return response()->json([
                'message' => 'Token tidak valid atau sudah di-logout.',
            ], 401);
        }

        return response()->json([
            'message' => 'Logout berhasil. Token telah dinonaktifkan.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'confirmed', Password::min(6)],
        ], [
            'current_password.required' => 'Kata sandi lama wajib diisi.',
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'new_password.min' => 'Kata sandi baru minimal 6 karakter.',
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Kata sandi lama tidak sesuai.',
                'errors' => [
                    'current_password' => ['Kata sandi lama tidak sesuai.'],
                ],
            ], 422);
        }

        if (Hash::check($validated['new_password'], $user->password)) {
            return response()->json([
                'message' => 'Kata sandi baru tidak boleh sama dengan kata sandi lama.',
                'errors' => [
                    'new_password' => ['Kata sandi baru tidak boleh sama dengan kata sandi lama.'],
                ],
            ], 422);
        }

        $user->update([
            'password' => Hash::make($validated['new_password']),
            'is_default_password' => false,
        ]);

        $user->load('division:id,name');

        return response()->json([
            'message' => 'Kata sandi berhasil diperbarui.',
            'user' => $this->formatUser($user),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->username,
            'name' => $user->name,
            'role' => $user->role,
            'division_id' => $user->division_id,
            'division' => $user->division ? [
                'id' => $user->division->id,
                'name' => $user->division->name,
            ] : null,
            'is_default_password' => (bool) $user->is_default_password,
        ];
    }
}
