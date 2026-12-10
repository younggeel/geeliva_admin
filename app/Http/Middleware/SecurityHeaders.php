<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Browser-side hardening for every response:
 * - the admin panel cannot be framed by other sites (clickjacking)
 * - no MIME sniffing, no <object>/<embed>, no <base> hijacking
 * - referrers do not leak full admin URLs to other sites
 * - HTTPS is remembered by the browser once the site is served over HTTPS
 *
 * A full script CSP is not set: the pages rely on inline scripts and handlers.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $headers->set('X-Content-Type-Options', 'nosniff', false);
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), payment=(), usb=(), geolocation=(self)', false);
        if (!$headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', "frame-ancestors 'self'; object-src 'none'; base-uri 'self'");
        }
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000', false);
        }
        $headers->remove('X-Powered-By');

        return $response;
    }
}
