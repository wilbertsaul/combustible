<?php

namespace App\Http\Middleware;

use App\Sitio\Consulta;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/** Guarda el HTML de las páginas sin parámetros hasta la siguiente importación. */
class PaginaEnCache
{
    public function __construct(private Consulta $consulta) {}

    public function handle(Request $request, Closure $next): Response
    {
        $ultima = $this->consulta->ultima();
        if (! $request->isMethod('GET') || $request->getQueryString() !== null || ! $ultima) {
            return $next($request);
        }
        // La clave cambia con cada importación, cada día (por "hoy" y "ayer") y si la fuente se atrasa.
        $clave = sha1(implode('|', [$ultima->id, now()->toDateString(), (int) $this->consulta->atrasado(), $request->path()]));
        $cache = Cache::store('paginas');
        if ($html = $cache->get($clave)) {
            return response($html['cuerpo'])->header('Content-Type', $html['tipo'])->header('X-Cache', 'si');
        }
        $r = $next($request);
        if ($r->getStatusCode() === 200) {
            $cache->put($clave, ['cuerpo' => $r->getContent(), 'tipo' => $r->headers->get('Content-Type')], now()->addDay());
        }

        return $r;
    }
}
