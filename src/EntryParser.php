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
            \preg_match('/<ptd>(.*?)<\/ptd>/s', $dirBlock, $m);
            $pathToDir = \trim($m[1]);
            unset($m);

            foreach ($prepare->entryIterator($dirBlock, true) as $entryContent) {
                // Парсим entryContent: <dt>...</dt>(<s>...</s>|<is-dir/>)<n>...</n>
                \preg_match('/<dt>(.*?)<\/dt>(?:<s>(.*?)<\/s>|<is-dir\/>)<n>(.*?)<\/n>/s', $entryContent, $em);

                $dateTimeStr = $em[1];
                $isDir = \str_contains($entryContent, '<is-dir/>');
                $size = $isDir ? null : (int)$em[2];
                // trim запрещен из-за пробелов в имени
                $nameFile = $em[3];

                $modifiedAt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $dateTimeStr);
                $pathToFile = $pathToDir . '/' . $nameFile;

                yield \DIClass(SplFileInfo::class, [$pathToFile, $nameFile, $isDir, $size, $modifiedAt, $searchDir]);
            }
        }
    }
}
