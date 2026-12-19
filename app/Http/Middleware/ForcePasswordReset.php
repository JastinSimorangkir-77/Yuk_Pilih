<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordReset
{
    public function handle(Request $request, Closure $next): Response
    {
        $isApi = $request->is('api/*') || $request->is('v1/api/*') || $request->expectsJson();
        $user = $isApi ? auth('api')->user() : auth('web')->user();

        if (! $user || ! $user->is_default_password) {
            return $next($request);
        }

        if ($isApi) {
            $allowedPaths = [
                'api/auth/me',
                'api/auth/logout',
                'api/auth/reset_password',
            ];

            if (in_array(trim($request->path(), '/'), $allowedPaths, true)) {
                return $next($request);
            }

            return response()->json([
                'message' => 'Anda wajib mengganti kata sandi default sebelum mengakses layanan lain.',
                'require_password_reset' => true,
            ], 403);
        }

        if ($request->routeIs('password.force', 'password.force.update', 'logout')) {
            return $next($request);
        }

        return redirect()->route('password.force')
            ->with('warning', 'Silakan ganti kata sandi default Anda untuk melanjutkan.');
    }
}
