<?php

namespace App\Importador;

use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\CachingStrategyFactoryInterface;
use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\CachingStrategyInterface;
use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\FileBasedStrategy;
use OpenSpout\Reader\XLSX\Manager\SharedStringsCaching\InMemoryStrategy;

/**
 * Guarda en memoria los textos del Excel. OpenSpout estima 12 KB por texto y, con unos
 * 28 000 textos, decide usar archivos temporales: el mismo resultado, 8 veces más lento.
 * En la práctica ocupan unos pocos MB. Solo un archivo anormalmente grande usa el disco.
 */
class TextosEnMemoria implements CachingStrategyFactoryInterface
{
    private const MAXIMO = 500_000;

    public function createBestCachingStrategy(?int $sharedStringsUniqueCount, string $tempFolder): CachingStrategyInterface
    {
        return $sharedStringsUniqueCount !== null && $sharedStringsUniqueCount <= self::MAXIMO
            ? new InMemoryStrategy($sharedStringsUniqueCount)
            : new FileBasedStrategy($tempFolder, 10_000);
    }
}
