<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    /**
     * Restrict administrative endpoints strictly to the Super Admin (Ishan).
     * Never relies solely on hiding frontend links; always returns 403 Forbidden.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user || !$user->isActive() || !$user->isSuperAdmin()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Forbidden. Super Admin access required.',
                ], 403);
            }

            abort(403, 'Forbidden. Only the Super Admin can access this section.');
        }

        return $next($request);
    }
}
