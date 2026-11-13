<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

/**
 * @internal \Inilim\WinDirFinder
 */
abstract class Tool
{
    static function cleanEmptyLine(string &$value): void
    {
        // Удаляет строки, которые содержат только пробельные символы и перенос строки
        $value = (string) \preg_replace('/^[ \t]*\R/m', '', $value);
    }
}
