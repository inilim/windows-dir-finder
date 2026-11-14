<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\LarStr;

/**
 * @internal \Inilim\WinDirFinder
 */
final class EntryParser
{
    /**
     * Разбирает вывод `dir` с ленивой очисткой: после yield каждого блока
     * исходный текст Output освобождается от обработанных фрагментов.
     *
     * @return \Generator<int,SplFileInfo>
     */
    function parseWithLazyClear(Output $output): \Generator
    {
        $prepare = \DIClass(PrepareOutput::class);
        $searchDir = $output->pathToDir;
        $ignoreDotFiles = (bool) ($output->mode & Mode::IGNORE_DOT_FILES);

        foreach ($prepare->tagDirIterator($output, true) as $tagDir) {
            // Извлекаем путь директории из <ptd>
            \preg_match('/<ptd>(.*?)<\/ptd>/s', $tagDir, $m);
            $pathToDir = $m[1];
            unset($m);

            // Пропускаем целый блок директории, если она сама или кто-то из её
            // предков — dot-директория. Экономим SplFileInfo и все дальнейшие фильтры.
            if ($ignoreDotFiles && $this->isDotPath($pathToDir, $searchDir)) {
                continue;
            }

            foreach ($prepare->tagEntryIterator($tagDir, true) as $tagEntry) {
                $isDir = \str_contains($tagEntry, '<is-dir/>');
                if ($isDir) {
                    $tagEntry = \strtr($tagEntry, ['<is-dir/>' => '']);
                    $pattern = '/<dt>(.*?)<\/dt><n>(.*?)<\/n>/s';
                } else {
                    $pattern = '/<dt>(.*?)<\/dt><s>(.*?)<\/s><n>(.*?)<\/n>/s';
                }

                \preg_match($pattern, $tagEntry, $em);

                $dateTimeStr = $em[1];
                $size = $isDir ? null : (int)$em[2];
                // trim запрещен из-за пробелов в имени
                $nameFile = $isDir ? $em[2] : $em[3];

                // Пропускаем записи, имя которых начинается с точки,
                // прямо на уровне строки — не строя SplFileInfo.
                if ($ignoreDotFiles && \str_starts_with($nameFile, '.')) {
                    continue;
                }

                $modifiedAt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $dateTimeStr);
                $pathToFile = $pathToDir . '/' . $nameFile;

                yield \DIClass(SplFileInfo::class, [$pathToFile, $nameFile, $isDir, $size, $modifiedAt, $searchDir]);
            } // foreach entry
        } // foreach dir
    }

    /**
     * Проверяет, содержит ли путь $pathToDir относительно $searchDir
     * хотя бы один сегмент, начинающийся с точки (например ".git", ".idea").
     * Корень $searchDir сам по себе не считается dot-путём.
     */
    private function isDotPath(string $pathToDir, string $searchDir): bool
    {
        $prefix = $searchDir . '/';

        if (!\str_starts_with($pathToDir, $prefix)) {
            return false;
        }

        $relative = \substr($pathToDir, \strlen($prefix));

        if ('' === $relative) {
            return false;
        }

        return \str_contains($relative, '/.');

        // foreach (\explode('/', $relative) as $segment) {
        //     if (\str_starts_with($segment, '.')) {
        //         return true;
        //     }
        // }

        // return false;
    }
}
