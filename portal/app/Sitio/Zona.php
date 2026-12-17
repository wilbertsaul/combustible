<?php

namespace App\Sitio;

use Illuminate\Support\Facades\DB;

/** Una zona con sus zonas superiores. La zona 0 es todo el Perú. */
class Zona
{
    /** @param list<object> $camino de departamento a distrito */
    public function __construct(public array $camino = []) {}

    public static function porRuta(string $ruta): ?self
    {
        if ($ruta === '') {
            return new self;
        }
        $rutas = [];
        $acumulada = '';
        foreach (explode('/', $ruta) as $p) {
            $rutas[] = $acumulada = ltrim($acumulada.'/'.$p, '/');
        }
        $camino = DB::table('zonas')->whereIn('ruta', $rutas)->orderBy('nivel')->get()->all();

        return count($camino) === count($rutas) ? new self($camino) : null;
    }

    public static function deGrifo(object $g): self
    {
        return new self(DB::table('zonas')->whereIn('id', [$g->departamento_id, $g->provincia_id, $g->distrito_id])->orderBy('nivel')->get()->all());
    }

    public function nivel(): int
    {
        return count($this->camino);
    }

    public function id(): int
    {
        return $this->camino ? (int) end($this->camino)->id : 0;
    }

    public function ruta(): string
    {
        return $this->camino ? end($this->camino)->ruta : '';
    }

    public function nombre(): string
    {
        return $this->camino ? end($this->camino)->nombre : 'Perú';
    }

    /** Para usar después de "en": "el Perú", "la provincia de Cusco", "Wanchaq". */
    public function lugar(): string
    {
        return match ($this->nivel()) {
            0 => 'el Perú',
            1 => $this->nombre() === 'Callao' ? 'el Callao' : $this->nombre(),
            2 => 'la provincia de '.$this->nombre(),
            default => $this->nombre(),
        };
    }

    /** "del Perú", "de Wanchaq" */
    public function deLugar(): string
    {
        $l = $this->lugar();

        return str_starts_with($l, 'el ') ? 'd'.$l : 'de '.$l;
    }

    /** Columna de "grifos" que filtra por esta zona. */
    public function columna(): ?string
    {
        return [null, 'departamento_id', 'provincia_id', 'distrito_id'][$this->nivel()];
    }

    public function padre(): self
    {
        return new self(array_slice($this->camino, 0, -1));
    }

    /** "distrito" en una página de provincia, etc. */
    public function tipoHijas(): string
    {
        return ['departamento', 'provincia', 'distrito', 'grifo'][$this->nivel()];
    }
}
