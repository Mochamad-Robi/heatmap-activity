<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua respons:
 * - CSP: skrip/gaya/koneksi hanya dari server sendiri (+ ubin peta OSM), tidak boleh di-iframe.
 * - Anti clickjacking, anti MIME sniffing, referrer & permission dibatasi, HSTS saat HTTPS.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Saat `npm run dev`, aset dimuat dari server Vite (alamatnya ada di public/hot).
        $vite = '';
        $hot = public_path('hot');
        if (app()->isLocal() && is_file($hot)) {
            $origin = rtrim(trim((string) file_get_contents($hot)), '/');
            $ws = preg_replace('#^http#', 'ws', $origin);
            $vite = " {$origin} {$ws}";
        }

        $tiles = 'https://tile.openstreetmap.org https://*.tile.openstreetmap.fr https://*.tile.opentopomap.org';

        // 'unsafe-inline' & 'unsafe-eval' masih dibutuhkan Alpine.js dan skrip kecil di view.
        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'{$vite}",
            "style-src 'self' 'unsafe-inline'{$vite}",
            "img-src 'self' data: blob: {$tiles}",
            "font-src 'self' data:",
            "connect-src 'self'{$vite}",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);

        $headers = [
            'Content-Security-Policy' => $csp,
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }
        $response->headers->remove('X-Powered-By');
        header_remove('X-Powered-By');

        return $response;
    }
}