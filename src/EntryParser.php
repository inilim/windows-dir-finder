<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\VD;

/**
 * @internal \Inilim\WinDirFinder
 */
final class EntryParser
{
    /**
     * @return \Generator<int,SplFileInfo>
     */
    function parseWithLazyClear(Output $output): \Generator
    {
        $prepare = \DIClass(PrepareOutput::class);
        $searchDir = $output->pathToDir;
        $mode = $output->mode;

        foreach ($prepare->tagDirIterator($output, true) as $tagDir) {


            if ($mode & Mode::IGNORE_DOT_FILES) {
                // TODO тут
            }



            // Извлекаем путь директории из <ptd>
            \preg_match('/<ptd>(.*?)<\/ptd>/s', $tagDir, $m);
            $pathToDir = \trim($m[1]);
            unset($m);

            foreach ($prepare->tagEntryIterator($tagDir, true) as $tagEntry) {

                // VD::de($tagEntry);

                $isDir = \str_contains($tagEntry, '<is-dir/>');
                if ($isDir) {
                    $tagEntry = \strtr($tagEntry, ['<is-dir/>' => '']);
                    $pattern = '/<dt>(.*?)<\/dt><n>(.*?)<\/n>/s';
                } else {
                    $pattern = '/<dt>(.*?)<\/dt><s>(.*?)<\/s><n>(.*?)<\/n>/s';
                }

                \preg_match($pattern, $tagEntry, $em);

                // VD::dd($em);

                $dateTimeStr = $em[1];
                $size = $isDir ? null : (int)$em[2];
                // trim запрещен из-за пробелов в имени
                $nameFile = $isDir ? $em[2] : $em[3];

                $modifiedAt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $dateTimeStr);
                $pathToFile = $pathToDir . '/' . $nameFile;

                // VD::dd($pathToFile);

                yield \DIClass(SplFileInfo::class, [$pathToFile, $nameFile, $isDir, $size, $modifiedAt, $searchDir]);
            } // foreach entry
        } // foreach dir
    }
}
