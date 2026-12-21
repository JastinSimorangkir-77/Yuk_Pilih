<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $isApi = $request->is('api/*') || $request->is('v1/api/*') || $request->expectsJson();
        $user = $isApi ? auth('api')->user() : auth('web')->user();

        if (! $user) {
            if ($isApi) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('login');
        }

        $allowed = $roles;
        if (in_array('admin', $roles, true) && ! in_array('super_admin', $allowed, true)) {
            $allowed[] = 'super_admin';
        }

        if (! in_array($user->role, $allowed, true)) {
            if ($isApi) {
                return response()->json([
                    'message' => 'Anda tidak memiliki izin untuk mengakses tindakan ini.',
                ], 403);
            }

            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
