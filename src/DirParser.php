<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\LarStr;
use Inilim\Tool\Path;

/**
 * @internal \Inilim\WinDirFinder
 */
final class DirParser
{
    /**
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

        foreach (\explode("\n", $output->value) as $line) {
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

    private static function parseDateTime(string $date, string $time): ?\DateTimeImmutable
    {
        $trim = LarStr::__asClosure('trim');
        /** @var \Closure(string): string $trim */

        $date = $trim($date);
        $time = $trim($time);
        $time = \preg_replace('/[ \t]+/', ' ', $time) ?? $time;

        $dateFormats = [
            'd.m.Y',
            'd/m/Y',
            'Y-m-d',
            'm/d/Y',
            'd.m.y',
            'd/m/y',
        ];

        $timeFormats = [
            'H:i',
            'H:i:s',
            'g:i A',
            'g:i:s A',
        ];

        foreach ($dateFormats as $dateFormat) {
            foreach ($timeFormats as $timeFormat) {
                $dateTime = \DateTimeImmutable::createFromFormat(
                    '!' . $dateFormat . ' ' . $timeFormat,
                    $date . ' ' . $time
                );

                if (!($dateTime instanceof \DateTimeImmutable)) {
                    continue;
                }

                $errors = \DateTimeImmutable::getLastErrors();

                if (false === $errors || (0 === $errors['warning_count'] && 0 === $errors['error_count'])) {
                    return $dateTime;
                }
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