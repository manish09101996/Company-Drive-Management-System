<?php

namespace App\Http\Middleware;

use App\Models\FileShareLink;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidPublicShare
{
    /**
     * Validate a public share token before passing control to the public share controller.
     * Ensures invalid, restricted, disabled, expired, or deleted-file links are cleanly rejected
     * without leaking private file metadata or redirecting to the login page.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->route('token');

        if ($token === '' || !preg_match('/^[a-zA-Z0-9]{32,64}$/', $token)) {
            return $this->renderUnavailableResponse(
                'Link Unavailable',
                'This shared link is invalid or no longer available.',
                404
            );
        }

        $shareLink = FileShareLink::with(['file'])
            ->where('token', $token)
            ->first();

        if (!$shareLink || !$shareLink->file || $shareLink->file->trashed()) {
            return $this->renderUnavailableResponse(
                'Link Unavailable',
                'This shared link is invalid, has been revoked, or the file is no longer available.',
                404
            );
        }

        if ($shareLink->access_type !== FileShareLink::ACCESS_PUBLIC || !$shareLink->is_enabled) {
            return $this->renderUnavailableResponse(
                'Access Restricted',
                'Public sharing has been disabled for this file. Please contact the file owner for access.',
                403
            );
        }

        if ($shareLink->isExpired()) {
            return $this->renderUnavailableResponse(
                'Link Expired',
                'This shared link expired on ' . $shareLink->expires_at->format('M d, Y \a\t H:i') . '. Please request a new link from the file owner.',
                410
            );
        }

        $request->attributes->set('public_share_link', $shareLink);

        /** @var Response $response */
        $response = $next($request);

        return $this->applySecurityHeaders($response);
    }

    /**
     * Render a standalone error view with strict privacy headers.
     */
    protected function renderUnavailableResponse(string $title, string $message, int $status): Response
    {
        $response = response()->view('shares.unavailable', [
            'title' => $title,
            'message' => $message,
            'statusCode' => $status,
        ], $status);

        return $this->applySecurityHeaders($response);
    }

    /**
     * Attach security & privacy headers to prevent indexing, referrer token leaks, and clickjacking.
     */
    protected function applySecurityHeaders(Response $response): Response
    {
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        if (!$response->headers->has('Cache-Control') || str_contains((string) $response->headers->get('Cache-Control'), 'public')) {
            $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0');
        }

        return $response;
    }
}
