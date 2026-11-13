<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\LarStr;
use Inilim\Tool\Obj;
use Inilim\Tool\Path;

/**
 * @internal \Inilim\WinDirFinder
 */
final class DirParser
{
    /**
     * Обходит вывод `dir` один раз через ленивый генератор — без
     * материализации массива строк. Для рекурсивного `/s` по большому
     * дереву вывод может быть в десятки МБ, и `explode` раздул бы пик
     * памяти в 2–3 раза только ради одного прохода.
     *
     * @return Entry[]
     */
    static function parse(Output $output, string $root): array
    {
        $normalize = Path::__asClosure('normalize');
        /** @var \Closure(string): string $normalize */

        $trim = LarStr::__asClosure('trim');
        /** @var \Closure(string): string $trim */

        $root = $normalize($root);
        $currentDir = $root;
        $entries = [];

        // $output не делаем unset: генератор уже захватил строку (COW),
        // обёртка Output всё равно доживёт до конца метода.
        foreach (Obj::stringAndSeparatorGenerator($output->value, "\n") as $line) {
            // Заголовок группы: "Directory of D:\path" на английской Windows,
            // "Содержимое папки D:\path" на русской.
            if (1 === \preg_match('/^[ \t]*(?:Directory of|Содержимое папки)[ \t]+(.+?)[ \t]*$/ui', $line, $m)) {
                $currentDir = $normalize($trim($m[1]));
                continue;
            }

            if (1 !== \preg_match('/^[ \t]*(\d{1,2}[.\/]\d{1,2}[.\/]\d{2,4}|\d{4}-\d{2}-\d{2})[ \t]+(\d{1,2}:\d{2}(?::\d{2})?[ \t]*(?:[AP]M)?)[ \t]+(.+)$/i', $line, $m)) {
                continue;
            }

            $date = $m[1];
            $time = $m[2];
            $rest = $m[3];

            if (1 !== \preg_match('/^[ \t]*(<DIR>|\d+)[ \t]+(.+)$/i', $rest, $m2)) {
                continue;
            }

            $isDir = '<DIR>' === \strtoupper($m2[1]);
            $size = $isDir ? null : (int) $m2[1];
            $name = $trim($m2[2]);

            if ('' === $name || '.' === $name || '..' === $name) {
                continue;
            }

            $modifiedAt = self::parseDateTime($date, $time);
            $path = self::joinPath($currentDir, $name);

            $entries[] = \DIClass(Entry::class, [$path, $name, $isDir, $size, $modifiedAt, $root]);
        }

        return $entries;
    }

    /**
     * `dir` печатает дату/время в формате системной локали. Поддерживаем
     * основные варианты: `dd.mm.yyyy` (русская), `mm/dd/yyyy` с 12-часовым
     * временем (американская), а также ISO-подобный `yyyy-mm-dd`.
     */
    private static function parseDateTime(string $date, string $time): ?\DateTimeImmutable
    {
        $trim = LarStr::__asClosure('trim');
        /** @var \Closure(string): string $trim */

        $time = \preg_replace('/[ \t]+/', ' ', $trim($time)) ?? $trim($time);
        $input = $trim($date) . ' ' . $time;

        $formats = [
            'd.m.Y H:i',
            'd.m.Y H:i:s',
            'd.m.y H:i',
            'd.m.y H:i:s',
            'd.m.Y g:i A',
            'm/d/Y H:i',
            'm/d/Y g:i A',
        ];

        foreach ($formats as $format) {
            $dateTime = \DateTimeImmutable::createFromFormat('!' . $format, $input);

            if (!($dateTime instanceof \DateTimeImmutable)) {
                continue;
            }

            $errors = \DateTimeImmutable::getLastErrors();

            if (false === $errors || (0 === $errors['warning_count'] && 0 === $errors['error_count'])) {
                return $dateTime;
            }
        }

        return null;
    }

    private static function joinPath(string $dir, string $name): string
    {
        $dir = \rtrim($dir, '\\/');
        $name = \ltrim($name, '\\/');

        if ('' === $dir) {
            return $name;
        }

        return $dir . '/' . $name;
    }
}