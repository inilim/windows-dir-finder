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
     * @param null|callable(array{path:string,name:string,isDir:bool,size:?int,modifiedAt:?\DateTimeImmutable}): bool $preAccept
     * @param null|callable(array{path:string,name:string,isDir:bool,size:?int,modifiedAt:?\DateTimeImmutable}): bool $postAccept
     * @return Entry[]
     */
    static function parse(Output $output, string $root, ?callable $preAccept = null, ?callable $postAccept = null): array
    {
        $normalize = Path::__asClosure('normalize');
        /** @var callable(string): string $normalize */

        $root = $normalize($root);
        $currentDir = $root;
        $entries = [];
        $iterator = Obj::stringAndSeparatorGenerator($output->value, "\n");
        unset($output);

        $trim = LarStr::__asClosure('trim');
        /** @var callable(string): string $trim */

        foreach ($iterator as $line) {
            if (1 === \preg_match('/^\s*(?:Directory of|Содержимое папки)\s+(.+?)\s*$/ui', $line, $m)) {
                $currentDir = $normalize($trim($m[1]));
                continue;
            }

            if (1 !== \preg_match('/^\s*(\d{1,2}[.\/]\d{1,2}[.\/]\d{2,4}|\d{4}-\d{2}-\d{2})\s+(\d{1,2}:\d{2}(?::\d{2})?\s*(?:[AP]M)?)\s+(.+)$/i', $line, $m)) {
                continue;
            }

            $date = $m[1];
            $time = $m[2];
            $rest = $m[3];

            if (1 !== \preg_match('/^\s*(<DIR>|\d+)\s+(.+)$/i', $rest, $m2)) {
                continue;
            }

            $isDir = '<DIR>' === \strtoupper($m2[1]);
            $size = $isDir ? null : (int) $m2[1];
            $name = $trim($m2[2]);

            if ('' === $name || '.' === $name || '..' === $name) {
                continue;
            }

            $path = self::joinPath($currentDir, $name);

            /** @var array{path:string,name:string,isDir:bool,size:?int,modifiedAt:?\DateTimeImmutable} $ctx */
            $ctx = [
                'path' => $path,
                'name' => $name,
                'isDir' => $isDir,
                'size' => $size,
                'modifiedAt' => null,
            ];

            if (null !== $preAccept && !$preAccept($ctx)) {
                continue;
            }

            $modifiedAt = self::parseDateTime($date, $time);
            $ctx['modifiedAt'] = $modifiedAt;

            if (null !== $postAccept && !$postAccept($ctx)) {
                continue;
            }

            $entries[] = \DIClass(Entry::class, [$path, $name, $isDir, $size, $modifiedAt, $root]);
        }

        return $entries;
    }

    private static function parseDateTime(string $date, string $time): ?\DateTimeImmutable
    {
        $trim = LarStr::__asClosure('trim');
        /** @var callable(string): string $trim */

        $date = $trim($date);
        $time = \preg_replace('/\s+/', ' ', $trim($time)) ?? $trim($time);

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