<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class InformacionController extends Controller
{
    public const PAGINAS = [
        'metodologia' => ['De dónde salen estos precios', 'Fuente, frecuencia y reglas con las que se muestran los precios de combustible declarados a Osinergmin.'],
        'guias/tipos-de-combustible' => ['Regular, premium, gasohol y gasolina: en qué se diferencian', 'Qué significan los nombres de los combustibles que venden los grifos del Perú y cómo compararlos.'],
        'guias/fecha-de-un-precio' => ['Cómo leer la fecha de un precio', 'Por qué un precio publicado hace varios días puede seguir vigente y cuándo conviene desconfiar.'],
        'guias/reportar-un-precio' => ['Qué hacer si el grifo cobra otro precio', 'Pasos para confirmar y reportar un precio distinto al que el grifo declaró.'],
        'contacto' => ['Contacto', 'Cómo avisar de un error o comunicarse con el sitio.'],
        'privacidad' => ['Privacidad y cookies', 'Qué datos trata este sitio y qué cookies usa.'],
        'terminos' => ['Términos de uso', 'Condiciones de uso del sitio y límites de la información.'],
    ];

    public function ver(Request $request)
    {
        $pagina = $request->route()->defaults['pagina'];
        [$titulo, $descripcion] = self::PAGINAS[$pagina];

        return response()->view('informacion.'.str_replace(['guias/', '/'], ['guia-', '-'], $pagina), [
            'titulo' => $titulo, 'descripcion' => $descripcion, 'indexar' => true, 'canonica' => url($pagina),
            'ultima' => $this->consulta->ultima(), 'vista' => null,
        ]);
    }

    /** Para el monitoreo: 200 si los precios están al día, 503 si la fuente se atrasó. */
    public function estado()
    {
        $mal = $this->consulta->atrasado();

        return response()->json(['estado' => $mal ? 'atrasado' : 'ok', 'archivo' => $this->consulta->ultima()?->archivo_en], $mal ? 503 : 200)
            ->header('Cache-Control', 'no-store');
    }
}
