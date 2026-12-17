<?php

namespace App\Console\Commands;

use App\Importador\Descargador;
use App\Importador\Importador;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

class CargarCopias extends Command
{
    protected $signature = 'combustible:cargar-copias {carpeta}';

    protected $description = 'Carga en orden las copias del Excel guardadas por guardar_excel.sh';

    public function handle(Importador $importador): int
    {
        $carpeta = rtrim($this->argument('carpeta'), '/');
        $fechas = $this->fechas($carpeta.'/versiones.csv');
        $copias = [];
        foreach (glob($carpeta.'/evpc_*.xlsx') ?: [] as $f) {
            if (! preg_match('/evpc_(\d{8}_\d{6})_([0-9a-f]{8})\.xlsx$/', $f, $m)) {
                continue;
            }
            $copias[] = [$f, $fechas[$m[2]] ?? CarbonImmutable::createFromFormat('Ymd_His', $m[1], 'America/Lima')];
        }
        usort($copias, fn ($a, $b) => $a[1] <=> $b[1]);
        if (! $copias) {
            $this->warn('No hay copias para cargar en '.$carpeta.'.');

            return self::SUCCESS;
        }

        $cargadas = 0;
        foreach ($copias as [$f, $fecha]) {
            try {
                $r = $importador->importar($f, $fecha);
                $cargadas += $r->resultado === 'importada' ? 1 : 0;
                $this->line(basename($f).': '.$r->resultado);
            } catch (Throwable $e) {
                $this->error(basename($f).': '.$e->getMessage());
            }
        }
        $this->info("Copias cargadas: {$cargadas} de ".count($copias).'.');

        return self::SUCCESS;
    }

    /** @return array<string,CarbonImmutable> fecha del archivo por los 8 primeros caracteres de su hash */
    private function fechas(string $csv): array
    {
        $salida = [];
        if (is_file($csv) && ($h = fopen($csv, 'r'))) {
            while (($l = fgetcsv($h, escape: '')) !== false) {
                $fecha = Descargador::fecha($l[2] ?? null);
                if ($fecha && strlen($l[3] ?? '') === 64) {
                    $salida[substr($l[3], 0, 8)] ??= $fecha;
                }
            }
            fclose($h);
        }

        return $salida;
    }
}
