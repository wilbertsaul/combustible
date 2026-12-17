<?php

namespace App\Importador;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class Descargador
{
    private const DIAS_COPIAS = 14;

    /**
     * Descarga el Excel si cambió. Devuelve null cuando la fuente responde "sin cambios".
     *
     * @return array{ruta:string,archivo_en:CarbonImmutable,etag:?string,modificado:?string}|null
     */
    public function descargar(?object $ultima): ?array
    {
        $carpeta = storage_path('app/excel');
        File::ensureDirectoryExists($carpeta);
        $tmp = $carpeta.'/descarga.tmp';
        $anio = CarbonImmutable::now('America/Lima')->year;

        $r = $this->pedir(str_replace('{anio}', (string) $anio, config('combustible.url')), $tmp, $ultima);
        if ($r->status() === 404) {
            // En el cambio de año la ruta puede tardar en existir: se busca el enlace en la página oficial.
            $r = $this->pedir($this->enlaceVigente(), $tmp, $ultima);
        }
        if ($r->status() === 304) {
            File::delete($tmp);

            return null;
        }
        if (! $r->successful()) {
            File::delete($tmp);
            throw new ImportacionInvalida("Osinergmin respondió {$r->status()}.");
        }

        $modificado = $r->header('Last-Modified') ?: null;
        $fecha = self::fecha($modificado) ?? CarbonImmutable::now('America/Lima');
        $ruta = $carpeta.'/evpc_'.$fecha->format('Ymd_His').'_'.substr(hash_file('sha256', $tmp), 0, 8).'.xlsx';
        File::move($tmp, $ruta);
        $this->limpiar($carpeta);

        return ['ruta' => $ruta, 'archivo_en' => $fecha, 'etag' => $r->header('ETag') ?: null, 'modificado' => $modificado];
    }

    public static function fecha(?string $http): ?CarbonImmutable
    {
        if (! $http || ($t = strtotime($http)) === false) {
            return null;
        }

        return CarbonImmutable::createFromTimestamp($t, 'America/Lima');
    }

    private function pedir(string $url, string $destino, ?object $ultima): Response
    {
        return Http::withUserAgent(parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'combustible.jemigra.com')
            ->withHeaders(array_filter(['If-None-Match' => $ultima?->etag, 'If-Modified-Since' => $ultima?->modificado]))
            ->connectTimeout(20)->timeout(120)
            ->retry(3, 5000, fn ($e) => $e instanceof \Illuminate\Http\Client\ConnectionException, throw: false)
            ->sink($destino)->get($url);
    }

    private function enlaceVigente(): string
    {
        $html = Http::timeout(60)->get(config('combustible.pagina'))->throw()->body();
        if (! preg_match('~href=["\']([^"\']*Registrados-EVPC\.xlsx[^"\']*)["\']~i', $html, $m)) {
            throw new ImportacionInvalida('No se encontró el enlace al Excel en la página oficial.');
        }
        $url = html_entity_decode($m[1]);
        $url = str_starts_with($url, '/') ? 'https://www.osinergmin.gob.pe'.$url : $url;
        $host = (string) parse_url($url, PHP_URL_HOST);
        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! preg_match('/(^|\.)osinergmin\.gob\.pe$/', $host)) {
            throw new ImportacionInvalida('El enlace al Excel apunta fuera de osinergmin.gob.pe.');
        }

        return $url;
    }

    private function limpiar(string $carpeta): void
    {
        foreach (File::glob($carpeta.'/evpc_*.xlsx') as $f) {
            if (filemtime($f) < time() - self::DIAS_COPIAS * 86400) {
                File::delete($f);
            }
        }
    }
}
