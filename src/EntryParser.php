<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

/**
 * @internal \Inilim\WinDirFinder
 */
final class EntryParser
{
    /**
     * Один проход по тегированному выводу `dir` через ленивый генератор.
     *
     * @return \Generator<int,SplFileInfo>
     */
    function parse(Output $output, string $searchDir): \Generator
    {
        $prepare = \DIClass(PrepareOutput::class);

        foreach ($prepare->tagDirIterator($output, true) as $dirBlock) {
            // Извлекаем путь директории из <ptd>
            if (1 !== \preg_match('/<ptd>(.*?)<\/ptd>/s', $dirBlock, $m)) {
                continue;
            }
            $dirPath = \trim($m[1]);

            foreach ($prepare->entryIterator($dirBlock, true) as $entryContent) {
                // Парсим entryContent: <dt>...</dt>(<s>...</s>|<is-dir/>)<n>...</n>
                if (1 !== \preg_match('/<dt>(.*?)<\/dt>(?:<s>(\d+)<\/s>|<is-dir\/>)<n>(.*?)<\/n>/s', $entryContent, $em)) {
                    continue;
                }

                $dateTimeStr = $em[1];
                $size = isset($em[2]) && '' !== $em[2] ? (int) $em[2] : null;
                $name = \trim($em[3]);
                $isDir = \str_contains($entryContent, '<is-dir/>');

                $modifiedAt = $this->parseDateTime($dateTimeStr);
                $path = $this->joinPath($dirPath, $name);

                yield \DIClass(SplFileInfo::class, [$path, $name, $isDir, $size, $modifiedAt, $searchDir]);
            }
        }
    }

    /**
     * Парсит дату и время из тегированного вывода.
     */
    private function parseDateTime(string $dateTimeStr): ?\DateTimeImmutable
    {
        $dateTime = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $dateTimeStr);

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
        $dir = \rtrim($dir, '/');
        $name = \ltrim($name, '/');

        if ('' === $dir) {
            return $name;
        }

        return $dir . '/' . $name;
    }
}