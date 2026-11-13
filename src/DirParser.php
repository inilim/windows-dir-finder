<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\LarStr;

final class DirParser
{
    /**
     * @return Entry[]
     */
    static function parse(string $output, string $root): array
    {
        $root = self::normalizePath($root);
        $currentDir = $root;
        /** @var Entry[] $entries */
        $entries = [];
        /** @var string[] $lines */
        $lines = preg_split('/\R/', $output) ?: [];

        $trim = LarStr::__asClosure('trim');
        foreach ($lines as $line) {
            if (\preg_match('/^\s*(?:Directory of|Содержимое папки)\s+(.+?)\s*$/i', $line, $m) === 1) {
                $currentDir = self::normalizePath($trim($m[1]));
                continue;
            }

            if (\preg_match('/^\s*(\d{1,2}[.\/]\d{1,2}[.\/]\d{2,4}|\d{4}-\d{2}-\d{2})\s+(\d{1,2}:\d{2}(?::\d{2})?\s*(?:[AP]M)?)\s+(<DIR>|\d[\d,\.]*)\s+(.+?)\s*$/i', $line, $m) !== 1) {
                continue;
            }

            $name = $trim($m[4]);

            if ('' === $name || '.' === $name || '..' === $name) {
                continue;
            }

            $isDir = \strtoupper($m[3]) === '<DIR>';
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

                if (!$dateTime instanceof \DateTimeImmutable) {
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

    private static function normalizePath(string $path): string
    {
        $path = \str_replace('/', '\\', $path);
        $path = \preg_replace('/\\\\+/', '\\\\', $path) ?? $path;

        if (\preg_match('/^([A-Za-z]):\\\\?$/', $path, $m) === 1) {
            return $m[1] . ':\\';
        }

        $trimmed = \rtrim($path, '\\');

        return '' === $trimmed ? '\\' : $trimmed;
    }
}
