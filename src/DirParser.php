<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\LarStr;
use Inilim\Tool\Obj;
use Inilim\Tool\Str;

/**
 * @internal \Inilim\WinDirFinder
 */
final class DirParser
{
    /**
     * Один проход по выводу `dir` через ленивый генератор — без материализации
     * массива строк (для рекурсивного `/s` вывод может быть в десятки МБ).
     *
     * @return Entry[]
     */
    function parse(Output $output, string $searchDir): array
    {
        $trim = LarStr::__asClosure('trim');
        /** @var \Closure(string): string $trim */

        $currentDir = $searchDir;
        $entries = [];
        $iterator = Obj::stringAndSeparatorGenerator($output->value, "\n");
        unset($output); // free ram

        foreach ($iterator as $line) {
            // Ищет строку заголовка директории: "Directory of D:\path\to\dir"
            if (!Str::isMatch('/^[ \t]*(?:Directory of)[ \t]+(.+?)[ \t]*$/ui', $line, $m)) {
                // Если это не заголовок директории, пытаемся распарсить как запись файла/папки
            } else {
                $currentDir = $trim($m[1]);
                continue;
            }

            // Ищет основную строку записи (дата + время + остальное):
            // 1. Дата: dd.mm.yyyy | dd.mm.yy | dd/mm/yyyy | yyyy-mm-dd
            // 2. Время: H:i или g:i, опционально секунды :ss и AM/PM
            // 3. Остаток строки (размер/<DIR> и имя файла)
            if (!Str::isMatch('/^[ \t]*(\d{1,2}[.\/]\d{1,2}[.\/]\d{2,4}|\d{4}-\d{2}-\d{2})[ \t]+(\d{1,2}:\d{2}(?::\d{2})?[ \t]*(?:[AP]M)?)[ \t]+(.+)$/i', $line, $m)) {
                continue;
            }

            $date = $m[1];
            $time = $m[2];
            $rest = $m[3];

            // Ищет размер (число) или "<DIR>" и имя файла/папки в остатке строки
            if (!Str::isMatch('/^[ \t]*(<DIR>|\d+)[ \t]+(.+)$/i', $rest, $m2)) {
                continue;
            }

            $isDir = '<DIR>' === \strtoupper($m2[1]);
            $size = $isDir ? null : (int) $m2[1];
            $name = $trim($m2[2]);
            $modifiedAt = $this->parseDateTime($date, $time);
            $path = $this->joinPath($currentDir, $name);

            $entries[] = \DIClass(Entry::class, [$path, $name, $isDir, $size, $modifiedAt, $searchDir]);
        }

        return $entries;
    }

    /**
     * Формат даты/времени `dir` зависит от локали. Перебор форматов неоднозначен:
     * `11/12/2026` успешно парсится и как `m/d/Y`, и как `d/m/Y`. Поэтому базовый
     * формат выбираем по признакам: AM/PM → US `m/d/Y`; `.` → `d.m.Y`; `/` без
     * AM/PM → `d/m/Y`; `-` → `Y-m-d`. Секунды (`:s`) — по факту наличия в строке.
     */
    private function parseDateTime(string $date, string $time): ?\DateTimeImmutable
    {
        $trim = LarStr::__asClosure('trim');
        /** @var \Closure(string): string $trim */

        $date = $trim($date);
        $time = \preg_replace('/[ \t]+/', ' ', $trim($time)) ?? $trim($time);
        $upperTime = \strtoupper($time);
        $hasAmPm = \str_contains($upperTime, 'AM') || \str_contains($upperTime, 'PM');

        if ($hasAmPm) {
            $base = 'm/d/Y g:i';
            $suffix = ' A';
        } elseif (\str_contains($date, '.')) {
            $base = 'd.m.Y H:i';
            $suffix = '';
        } elseif (\str_contains($date, '/')) {
            $base = 'd/m/Y H:i';
            $suffix = '';
        } elseif (\str_contains($date, '-')) {
            $base = 'Y-m-d H:i';
            $suffix = '';
        } else {
            return null;
        }

        // Проверяет наличие секунд в строке времени (паттерн ":ss")
        $hasSeconds = Str::isMatch('/:\d{2}:\d{2}/', $time);
        $format = $base . ($hasSeconds ? ':s' : '') . $suffix;

        $dateTime = \DateTimeImmutable::createFromFormat('!' . $format, $date . ' ' . $time);

        if (!($dateTime instanceof \DateTimeImmutable)) {
            return null;
        }

        $errors = \DateTimeImmutable::getLastErrors();

        if (false !== $errors && (0 !== $errors['warning_count'] || 0 !== $errors['error_count'])) {
            return null;
        }

        return $dateTime;
    }

    /**
     * Объединяет путь к директории и имя файла/папки в единый путь.
     */
    private function joinPath(string $dir, string $name): string
    {
        $dir = \rtrim($dir, '\\/');
        $name = \ltrim($name, '\\/');

        if ('' === $dir) {
            return $name;
        }

        return $dir . '/' . $name;
    }
}