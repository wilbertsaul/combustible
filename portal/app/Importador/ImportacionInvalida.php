<?php

namespace App\Importador;

use RuntimeException;

/** El archivo no es confiable: se conservan los precios anteriores. */
class ImportacionInvalida extends RuntimeException {}
