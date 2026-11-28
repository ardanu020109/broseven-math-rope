<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');

        if ($request->isSecure() && config('broseven.security.hsts')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $mode = config('broseven.security.csp');

        if ($mode === 'enforce') {
            $response->headers->set('Content-Security-Policy', $this->policy());
        } elseif ($mode === 'report') {
            $response->headers->set('Content-Security-Policy-Report-Only', $this->policy());
        }

        return $response;
    }

    private function policy(): string
    {
        $options = (array) config('reverb.apps.apps.0.options', []);
        $host = $options['host'] ?? null;
        $secure = ($options['scheme'] ?? 'https') === 'https';
        $port = (int) ($options['port'] ?? ($secure ? 443 : 80));
        $ws = '';

        if (filled($host)) {
            $default = $secure ? 443 : 80;
            $ws = ' '.($secure ? 'wss' : 'ws').'://'.$host.($port !== $default ? ':'.$port : '');
        }

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self'",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com data:",
            "img-src 'self' data: blob:",
            "connect-src 'self'".$ws,
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]);
    }
}