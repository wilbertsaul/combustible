<?php

use App\Http\Controllers\BuscarController;
use App\Http\Controllers\HistorialController;
use App\Http\Controllers\InformacionController;
use App\Http\Controllers\MapaSitioController;
use App\Http\Controllers\PreciosController;
use App\Http\Middleware\PaginaEnCache;
use Illuminate\Support\Facades\Route;

Route::get('/buscar', BuscarController::class)->middleware('throttle:60,1');
Route::get('/estado', [InformacionController::class, 'estado'])->middleware('throttle:60,1');
Route::get('/robots.txt', [MapaSitioController::class, 'robots']);

Route::middleware(PaginaEnCache::class)->group(function () {
    Route::get('/sitemap.xml', [MapaSitioController::class, 'indice']);
    Route::get('/sitemap-{parte}.xml', [MapaSitioController::class, 'parte'])->where('parte', '[a-z]+(-\d+)?');

    foreach (array_keys(InformacionController::PAGINAS) as $pagina) {
        Route::get('/'.$pagina, [InformacionController::class, 'ver'])->defaults('pagina', $pagina);
    }

    Route::get('/grifo/{codigo}/{slug?}/{combustible?}', [HistorialController::class, 'grifo'])->where('codigo', '[0-9A-Za-z-]+');
    Route::get('/historial/{ruta?}', [HistorialController::class, 'zona'])->where('ruta', '[a-z0-9\-/]+');
    Route::get('/{ruta?}', PreciosController::class)->where('ruta', '[a-z0-9\-/]+');
});
