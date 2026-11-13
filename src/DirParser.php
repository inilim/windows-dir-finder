<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\LarStr;
use Inilim\Tool\Path;
use Inilim\Tool\VD;

/**
 * @internal \Inilim\WinDirFinder
 */
final class DirParser
{
    /**
     * @return Entry[]
     */
    static function parse(string $output, string $root): array
    {
        $normalize = Path::__asClosure('normalize');

        $root = $normalize($root);
        $currentDir = $root;
        /** @var Entry[] $entries */
        $entries = [];
        /** @var string[] $lines */
        $lines = \preg_split('/\R/', $output) ?: [];

        /** @var callable(string): string $trim */
        $trim = LarStr::__asClosure('trim');
        foreach ($lines as $line) {
            if (1 === \preg_match('/^\s*(?:Directory of|Содержимое папки)\s+(.+?)\s*$/ui', $line, $m)) {
                $currentDir = $normalize($trim($m[1]));
                continue;
            }

            // VD::de($line);

            if (1 !== \preg_match('/^\s*(\d{1,2}[.\/]\d{1,2}[.\/]\d{2,4}|\d{4}-\d{2}-\d{2})\s+(\d{1,2}:\d{2}(?::\d{2})?\s*(?:[AP]M)?)\s+(<DIR>|\d[\d,\.]*)\s+(.+?)\s*$/i', $line, $m)) {
                continue;
            }

            $name = $trim($m[4]);

            if ('' === $name || '.' === $name || '..' === $name) {
                continue;
            }

            $isDir = '<DIR>' === \strtoupper($m[3]);
            $size = $isDir ? null : (int) \preg_replace('/\D+/', '', $m[3]);
            $modifiedAt = self::parseDateTime($m[1], $m[2]);
            $path = self::joinPath($currentDir, $name);

            $entries[] = \DIClass(Entry::class, [$path, $name, $isDir, $size, $modifiedAt, $root]);
        }

        return $entries;
    }

    private static function parseDateTime(string $date, string $time): ?\DateTimeImmutable
    {
        $date = LarStr::trim($date);
        $time = \preg_replace('/\s+/', ' ', LarStr::trim($time)) ?? LarStr::trim($time);

        /** @var string[] $dateFormats */
        $dateFormats = [
            'd.m.Y',
            'd/m/Y',
            'Y-m-d',
            'm/d/Y',
            'd.m.y',
            'd/m/y',
        ];

        /** @var string[] $timeFormats */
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

                /** @var array{warning_count: int, error_count: int}|false $errors */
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

        return $dir . '\\' . $name;
    }
}
