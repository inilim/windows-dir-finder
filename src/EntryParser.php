<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\Obj;
use Inilim\Tool\Str;
use Inilim\WinDirFinder\Filter;

/**
 * @internal \Inilim\WinDirFinder
 */
final class EntryParser
{
    /**
     * @param string[] $defaultVcsPatterns
     * @param string[] $customVcsPatterns
     * @return \Generator<int,SplFileInfo>
     */
    function parse(Output $output, bool $lazyClear, array $defaultVcsPatterns, array $customVcsPatterns, Filter $filter): \Generator
    {
        if (!($output->prepare_mode & PrepareMode::CREATE_TAGS)) {
            throw Obj::sprintfLogicException('Output tags must be created before parsing entries.');
        }

        $prepare = \DIClass(PrepareOutput::class);
        $searchDir = $output->path_to_dir;
        $mode = $output->mode;
        $ignoreDotFiles = (bool) ($mode & Mode::IGNORE_DOT_FILES);

        // Какие фильтры можем принять на весь output, применяем тут

        $regexesOutput = [];
        if ([] !== $defaultVcsPatterns) {
            $quotedVcs = \array_map(
                static fn(string $pattern): string => \preg_quote($pattern, Filter::DELIMITER),
                $defaultVcsPatterns
            );
            $vcsAlt = \implode('|', $quotedVcs);

            $regexesOutput[] = [
                \sprintf('#<dir><ptd>[^<]*?/(?:\h*(?:%s))(?:/|</ptd>).*?</dir>#si', $vcsAlt),
                ''
            ];
            $regexesOutput[] = [
                \sprintf('#<e>(?:(?!</e>).)*?<n>\h*(?:%s)\h*</n>(?:(?!</e>).)*?</e>#si', $vcsAlt),
                ''
            ];
        }
        if ([] !== $filter->notNames) {
            $regexesOutput[] = [
                \sprintf('#<e>.*?<n>.*?(%s).*?</n></e>#m', \implode('|', $filter->notNames)),
                ''
            ];
        }
        if ([] !== $filter->notPaths) {
            // notPath тут частичный, поэтому он будет еще раз проверятся в entry
            $regexesOutput[] = [
                \sprintf('#<ptd>.*?(%s).*?</ptd>#m', \implode('|', $filter->notPaths)),
                ''
            ];
        }
        if ($ignoreDotFiles) {
            $qSearchDir = \preg_quote($searchDir, Filter::DELIMITER);
            // если папка начинается с точки (пробел перед точкой — тоже скрытый)

            // ".git" and " .git"
            $regexesOutput[] = [
                \sprintf('#<ptd>%s/\h*\..*?</ptd>#m', $qSearchDir),
                ''
            ];
            // если вложенная папка начинается с точки
            // ".gitignore" and " .gitignore"
            $regexesOutput[] = [
                \sprintf('#<ptd>%s.*?/\h*\..*?</ptd>#m', $qSearchDir),
                ''
            ];
            unset($qSearchDir);

            // файлы которые начинаются с точки с учетом пробела спереди.
            // ВАЖНО: пробел сам по себе — валидный символ имени, не фильтруем.
            $regexesOutput[] = [
                \sprintf('#<e>.*?<n>\h*%s.*?</n></e>#m', \preg_quote('.', Filter::DELIMITER)),
                ''
            ];
        }

        if ([] !== $regexesOutput) {
            $output_value = &$output->value;
            $output_value = \preg_replace(
                \array_column($regexesOutput, 0),
                \array_column($regexesOutput, 1),
                $output_value
            );
            unset($output_value);
        }
        unset($regexesOutput);


        foreach ($prepare->tagDirIterator($output, $lazyClear) as $tagDir) {
            [$tagDir] = $lazyClear ? [$tagDir] : $tagDir;


            // Фильтры output могут очищать entry
            if (!\str_contains($tagDir, '<e>')) {
                continue;
            }
            // Фильтры output могут очищать path to dir
            if (!\str_contains($tagDir, '<ptd>')) {
                continue;
            }

            // <ptd>D:/aicoder-projects/projects/windows-dir-finder/.sandbox</ptd>
            // <e><dt>2026-11-14 12:23:00</dt><is-dir/><n>  2-space-dir</n></e>
            // <e><dt>2026-11-14 12:19:00</dt><s>0</s><n>  2-space.txt</n></e>
            // <e><dt>2026-11-14 12:23:00</dt><is-dir/><n> 1-space-dir</n></e>
            // <e><dt>2026-11-14 12:19:00</dt><s>0</s><n> 1-space.txt</n></e>
            // <e><dt>2026-11-14 09:23:00</dt><s>2891</s><n>one_block_after_cleanup_output.out</n></e>
            // <e><dt>2026-11-13 11:31:00</dt><s>176434</s><n>original_output.out</n></e>
            // <e><dt>2026-11-13 13:08:00</dt><s>67632</s><n>original_output_short.out</n></e>
            // <e><dt>2026-11-13 17:09:00</dt><s>2384</s><n>RULES.md</n></e>
            // <e><dt>2026-11-14 14:46:00</dt><s>1942</s><n>test.php</n></e>
            // <e><dt>2026-11-13 17:58:00</dt><s>574</s><n>test2.php</n></e>
            // <fc>8<fc/><fts>251857</fts>

            // Извлекаем путь директории из <ptd>
            \preg_match('/<ptd>(.*?)<\/ptd>/', $tagDir, $m);
            $pathToDir = $m[1];
            unset($m);

            foreach ($prepare->tagEntryIterator($tagDir, $lazyClear) as $tagEntry) {
                [$tagEntry] = $lazyClear ? [$tagEntry] : $tagEntry;

                $isDir = \str_contains($tagEntry, '<is-dir/>');
                if ($isDir) {
                    $tagEntry = \strtr($tagEntry, ['<is-dir/>' => '']);
                    $pattern = '/<dt>(.*?)<\/dt><n>(.*?)<\/n>/s';
                } else {
                    $pattern = '/<dt>(.*?)<\/dt><s>(.*?)<\/s><n>(.*?)<\/n>/s';
                }

                \preg_match($pattern, $tagEntry, $em);

                // trim запрещен из-за пробелов в имени
                $nameFile = $isDir ? $em[2] : $em[3];

                // Фильтры name notName nameRegex notNameRegex
                if (!$this->passesNameFilters($nameFile, $filter)) {
                    continue;
                }

                $pathToFile = $pathToDir . '/' . $nameFile;

                // Фильтры path notPath pathRegex notPathRegex + кастомные VCS-паттерны
                if (!$this->passesPathFilters($pathToFile, $filter, $customVcsPatterns)) {
                    continue;
                }


                $dateTimeStr = $em[1];
                $size = $isDir ? null : (int)$em[2];
                $modifiedAt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $dateTimeStr);

                yield new SplFileInfo(
                    $pathToFile,
                    $nameFile,
                    $isDir,
                    $size,
                    $modifiedAt,
                    $searchDir,
                );
            } // foreach entry
        } // foreach dir
    }

    /**
     * Проверяет проходят ли entry name-фильтры.
     *
     * Логика:
     *   - names       — должен совпасть хотябы один (OR). Пустой массив — фильтр не задан.
     *   - nameRegexes — должен совпасть хотябы один (OR). Пустой массив — фильтр не задан.
     *   - notNames    — не должен совпасть ни один (AND).
     *   - notNameRegexes — не должен совпасть ни один (AND).
     *
     * Между группами (names, nameRegexes, notNames, notNameRegexes) — AND.
     */
    private function passesNameFilters(string $nameFile, Filter $filter): bool
    {
        // Str::isMatch
        $isMatch = Str::__asClosure('isMatch');
        /** @var \Closure(string,string):bool $isMatch */

        if ([] !== $filter->names) {
            $matched = false;
            foreach ($filter->names as $pattern) {
                if ($isMatch('#' . $pattern . '#', $nameFile)) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                return false;
            }
        }

        if ([] !== $filter->nameRegexes) {
            $matched = false;
            foreach ($filter->nameRegexes as $regex) {
                if ($isMatch($regex, $nameFile)) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                return false;
            }
        }

        foreach ($filter->notNames as $pattern) {
            if ($isMatch('#' . $pattern . '#', $nameFile)) {
                return false;
            }
        }

        foreach ($filter->notNameRegexes as $regex) {
            if ($isMatch($regex, $nameFile)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Проверяет проходят ли entry path-фильтры.
     *
     * Логика аналогична passesNameFilters(), только проверяется полный путь файла/директории.
     *
     * @param string[] $customVcsPatterns
     */
    private function passesPathFilters(string $pathToFile, Filter $filter, array $customVcsPatterns): bool
    {
        // Str::isMatch
        $isMatch = Str::__asClosure('isMatch');
        /** @var \Closure(string,string):bool $isMatch */

        foreach ($customVcsPatterns as $pattern) {
            if ($isMatch('#' . \preg_quote($pattern, Filter::DELIMITER) . '#', $pathToFile)) {
                return false;
            }
        }

        if ([] !== $filter->paths) {
            $matched = false;
            foreach ($filter->paths as $pattern) {
                if ($isMatch('#' . $pattern . '#', $pathToFile)) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                return false;
            }
        }

        if ([] !== $filter->pathRegexes) {
            $matched = false;
            foreach ($filter->pathRegexes as $regex) {
                if ($isMatch($regex, $pathToFile)) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                return false;
            }
        }

        foreach ($filter->notPaths as $pattern) {
            if ($isMatch('#' . $pattern . '#', $pathToFile)) {
                return false;
            }
        }

        foreach ($filter->notPathRegexes as $regex) {
            if ($isMatch($regex, $pathToFile)) {
                return false;
            }
        }

        return true;
    }
}
