<?php

namespace App\Http\Middleware;

use App\Models\MobileAccessToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateMobileToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $request->bearerToken();

        if (!$plainToken) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication token required.',
            ], 401);
        }

        $tokenRecord = MobileAccessToken::findActive($plainToken);

        if (!$tokenRecord) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid, expired, or revoked authentication token.',
            ], 401);
        }

        // Throttle DB updates for last_used_at to avoid unnecessary writes
        if ($tokenRecord->last_used_at === null || $tokenRecord->last_used_at->lt(now()->subMinutes(5))) {
            $tokenRecord->forceFill(['last_used_at' => now()])->save();
        }

        Auth::setUser($tokenRecord->user);
        $request->setUserResolver(fn () => $tokenRecord->user);
        $request->attributes->set('mobile_access_token', $tokenRecord);

        return $next($request);
    }
}
