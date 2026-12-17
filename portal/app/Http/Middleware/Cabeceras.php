<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Cabeceras
{
    public function handle(Request $request, Closure $next): Response
    {
        $r = $next($request);
        $r->headers->add([
            'Content-Security-Policy' => "default-src 'self'; script-src 'self'; style-src 'self'; style-src-attr 'unsafe-inline'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
        ]);
        if ($r->getStatusCode() === 200 && ! $r->headers->has('Cache-Control') || $r->headers->get('Cache-Control') === 'no-cache, private') {
            $r->headers->set('Cache-Control', $r->getStatusCode() === 200 ? 'public, max-age=120' : 'no-store');
        }

        return $r;
    }
}
