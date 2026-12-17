<?php

namespace App\Console\Commands;

use App\Importador\Descargador;
use App\Importador\Importador;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class Actualizar extends Command
{
    protected $signature = 'combustible:actualizar';

    protected $description = 'Descarga el Excel de Osinergmin y actualiza los precios';

    public function handle(Descargador $descargador, Importador $importador): int
    {
        // La primera vez se cargan las copias guardadas, en orden, para no perder historial.
        $copias = config('combustible.copias');
        if (! Importador::ultima() && $copias && is_dir($copias)) {
            $this->call('combustible:cargar-copias', ['carpeta' => $copias]);
        }

        $ultima = Importador::ultima();
        try {
            $d = $descargador->descargar($ultima);
            if ($d === null) {
                DB::table('importaciones')->insert(['iniciada_en' => now(), 'terminada_en' => now(), 'resultado' => 'sin_cambios', 'archivo_en' => $ultima?->archivo_en]);
                $this->info('Sin cambios en Osinergmin.');

                return self::SUCCESS;
            }
            $r = $importador->importar($d['ruta'], $d['archivo_en'], $d);
            $this->info($r->resultado === 'importada'
                ? "Importado: {$r->filas} filas, {$r->publicados} precios publicados, {$r->cambios} cambios."
                : 'El archivo no tiene cambios.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->fallo($e);

            return self::FAILURE;
        }
    }

    private function fallo(Throwable $e): void
    {
        $mensaje = $e->getMessage();
        // El importador ya registra sus errores; los de descarga se registran aquí.
        if (! DB::table('importaciones')->where('resultado', 'error')->where('iniciada_en', '>=', now()->subMinutes(5))->exists()) {
            DB::table('importaciones')->insert(['iniciada_en' => now(), 'terminada_en' => now(), 'resultado' => 'error', 'error' => mb_substr($mensaje, 0, 2000)]);
        }
        Log::error('Importación fallida: '.$mensaje);
        $this->error('Importación fallida: '.$mensaje.' Se conservan los precios anteriores.');

        $correo = config('combustible.alerta_correo');
        if ($correo && Cache::add('alerta_importacion', true, now()->addHours(6))) {
            try {
                Mail::raw("La importación de precios falló:\n\n{$mensaje}\n\nEl sitio sigue mostrando los precios anteriores.",
                    fn ($m) => $m->to($correo)->subject('Falló la importación de precios de combustible'));
            } catch (Throwable $x) {
                Log::error('No se pudo enviar la alerta: '.$x->getMessage());
            }
        }
    }
}
