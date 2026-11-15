<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

/**
 * @internal \Inilim\WinDirFinder
 */
abstract class Tool
{
    /**
     * Удаляет пустые строки из текста.
     */
    static function cleanEmptyLine(string &$value): void
    {
        // Удаляет строки, которые содержат только пробельные символы и перенос строки
        $value = (string) \preg_replace('/^\s*\R/m', '', $value);
    }

    static function lastNLines(string &$text, int $lines, string $dir_sep = "\n"): ?string
    {
        $pos  = \strlen($text);
        for ($i = 0; $i < $lines; $i++) {
            if ($pos <= 0) {
                return null;
            }                              // меньше $lines строк
            $prev = \strrpos($text, $dir_sep, $pos - \strlen($text) - 1);   // строго левее $pos
            if (false === $prev) {
                return null;
            }
            $pos = $prev;
        }
        return \substr($text, $pos + 1);
    }
}
