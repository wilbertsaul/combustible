<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('importaciones', function (Blueprint $t) {
            $t->id();
            $t->dateTime('iniciada_en')->index();
            $t->dateTime('terminada_en')->nullable();
            $t->string('resultado', 20)->index();          // importada, sin_cambios, error
            $t->dateTime('archivo_en')->nullable();         // Last-Modified, en hora de Lima
            $t->char('sha256', 64)->nullable()->index();
            $t->string('etag', 120)->nullable();
            $t->string('modificado', 60)->nullable();       // Last-Modified tal como llegó
            $t->unsignedInteger('filas')->default(0);
            $t->unsignedInteger('publicados')->default(0);
            $t->unsignedInteger('cambios')->default(0);
            $t->unsignedInteger('descartadas')->default(0);
            $t->text('error')->nullable();
        });

        Schema::create('zonas', function (Blueprint $t) {
            $t->id();
            $t->unsignedTinyInteger('nivel');               // 1 departamento, 2 provincia, 3 distrito
            $t->foreignId('padre_id')->nullable()->constrained('zonas');
            $t->string('nombre', 80);
            $t->string('ruta', 200)->unique();              // cusco/cusco/wanchaq
            $t->string('busqueda', 80)->index();
        });

        Schema::create('grifos', function (Blueprint $t) {
            $t->id();
            $t->string('codigo_osinerg', 20)->unique();
            $t->string('nro_registro', 40);
            $t->string('nombre', 200)->nullable();          // vacío si el titular es persona natural
            $t->string('direccion', 300);
            $t->foreignId('departamento_id')->constrained('zonas');
            $t->foreignId('provincia_id')->constrained('zonas');
            $t->foreignId('distrito_id')->constrained('zonas');
            $t->string('slug', 90);
            $t->string('busqueda', 600);
        });

        Schema::create('precios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('grifo_id')->constrained('grifos');
            $t->string('producto', 6);
            $t->unsignedTinyInteger('combustible');
            $t->decimal('precio', 8, 2);
            $t->dateTime('publicado_en');
            $t->boolean('atipico')->default(false);
            $t->boolean('vigente')->default(true);          // falso si ya no figura como disponible
            $t->unique(['grifo_id', 'producto']);
            $t->index(['combustible', 'vigente']);
        });

        Schema::create('historial_precios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('grifo_id')->constrained('grifos');
            $t->string('producto', 6);
            $t->unsignedTinyInteger('combustible');
            $t->decimal('precio', 8, 2);
            $t->dateTime('desde');                          // fecha en que el grifo lo publicó
            $t->dateTime('hasta')->nullable();              // cuándo lo reemplazó o lo retiró
            $t->foreignId('importacion_id')->constrained('importaciones');
            $t->unique(['grifo_id', 'producto', 'desde', 'precio'], 'historial_unico');
        });

        // zona_id 0 es todo el Perú.
        Schema::create('resumen_diario', function (Blueprint $t) {
            $t->unsignedBigInteger('zona_id');
            $t->unsignedTinyInteger('combustible');
            $t->date('fecha');
            $t->decimal('mediana', 8, 2);
            $t->decimal('bajo', 8, 2);                      // percentil 25
            $t->decimal('alto', 8, 2);                      // percentil 75
            $t->decimal('minimo', 8, 2);
            $t->decimal('maximo', 8, 2);
            $t->unsignedInteger('grifos');
            $t->dateTime('cambio_en');                      // último cambio real de estos valores
            $t->primary(['zona_id', 'combustible', 'fecha']);
            $t->index('fecha');
        });
    }

    public function down(): void
    {
        foreach (['resumen_diario', 'historial_precios', 'precios', 'grifos', 'zonas', 'importaciones'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
