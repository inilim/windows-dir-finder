<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\Closure\LarStr as ClosureLarStr;
use Inilim\Tool\Closure\Str as ClosureStr;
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
            throw new \LogicException('Output tags must be created before parsing entries.');
        }

        if ([] !== $filter->depths) {
            // Depth-фильтр: удаляем целые <dir> блоки, не подходящие по глубине

            (static function (Filter $filter, Output $output): void {
                $offset = 0;
                $searchDir = $output->path_to_dir;
                $output_value = &$output->value;
                $depths = &$filter->depths;
                $searchDirLen = \strlen($searchDir);
                $trim = ClosureLarStr::trim();

                while (\preg_match(
                    '/<dir><ptd>([^<]+)<\/ptd>.*?<\/dir>/s',
                    $output_value,
                    $match,
                    \PREG_OFFSET_CAPTURE,
                    $offset
                )) {
                    [$fullText, $fullOffset] = $match[0];
                    /**
                     * @var string $fullText
                     * @var int $fullOffset
                     */
                    $ptdPath = $match[1][0];
                    $len     = \strlen($fullText);

                    $relative = \substr($ptdPath, $searchDirLen);
                    $relative = $trim($relative, '/');
                    $depth    = '' === $relative ? 0 : \substr_count($relative, '/') + 1;

                    if (!\in_array($depth, $depths, true)) {
                        $output_value = \substr_replace($output_value, '', $fullOffset, $len);
                        $offset       = $fullOffset;
                    } else {
                        $offset = $fullOffset + $len;
                    }
                }
            })($filter, $output);
        }

        $prepare = \DIClass(PrepareOutput::class);
        $searchDir = $output->path_to_dir;
        $mode = $output->mode;
        $ignoreDotFiles = (bool) ($mode & Mode::IGNORE_DOT_FILES);

        // Какие фильтры можем принять на весь output, применяем тут
        $regexesOutput = [];
        if ([] !== $defaultVcsPatterns) {
            $t = [];
            // TODO Нужен тест который бы мог сломатся если нету preg_quote
            foreach ($defaultVcsPatterns as $pattern) {
                $t[] = \preg_quote($pattern, Filter::DELIMITER);
            }
            $t = \implode('|', $t);

            $regexesOutput[] = [
                \sprintf('#<dir><ptd>[^<]*?/(?:\h*(?:%s))(?:/|</ptd>).*?</dir>#si', $t),
                ''
            ];
            $regexesOutput[] = [
                \sprintf('#<e>(?:(?!</e>).)*?<n>\h*(?:%s)\h*</n>(?:(?!</e>).)*?</e>#si', $t),
                ''
            ];
            unset($t);
        }

        if ([] !== $filter->notNames) {
            $t = [];
            // TODO Нужен тест который бы мог сломатся если нету preg_quote
            foreach ($filter->notNames as $name) {
                $t[] = \preg_quote($name, Filter::DELIMITER);
            }
            $regexesOutput[] = [
                \sprintf('#<e>.*?<n>.*?(%s).*?</n></e>#m', \implode('|', $t)),
                ''
            ];
            unset($t);
        }

        if ([] !== $filter->notPaths) {

            $t = [];
            // TODO Нужен тест который бы мог сломатся если нету preg_quote
            foreach ($filter->notPaths as $path) {
                $t[] = \preg_quote($path, Filter::DELIMITER);
            }

            // notPath тут частичный, поэтому он будет еще раз проверятся в entry
            $regexesOutput[] = [
                \sprintf('#<ptd>.*?(%s).*?</ptd>#m', \implode('|', $t)),
                ''
            ];
            unset($t);
        }

        if ($ignoreDotFiles) {
            // TODO Нужен тест который бы мог сломатся если нету preg_quote
            $qSearchDir = \preg_quote($searchDir, Filter::DELIMITER);

            // если папка начинается с точки (пробел перед точкой - тоже скрытый)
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
            // ВАЖНО: пробел сам по себе - валидный символ имени, не фильтруем.
            $regexesOutput[] = [
                \sprintf('#<e>.*?<n>\h*%s.*?</n></e>#m', \preg_quote('.', Filter::DELIMITER)),
                ''
            ];
        } // $ignoreDotFiles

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
            \preg_match('/<ptd>(.*?)<\/ptd>/', $tagDir, $pathToDir);
            $pathToDir = $pathToDir[1];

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

                // Фильтры name notName nameRegex notNameRegex nameGlob notNameGlob
                if (!$this->passesNameFilters($nameFile, $filter)) {
                    continue;
                }

                $pathToFile = $pathToDir . '/' . $nameFile;

                // Фильтры path notPath pathRegex notPathRegex pathGlob notPathGlob + кастомные VCS-паттерны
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

    private function passesNameFilters(string $nameFile, Filter $filter): bool
    {
        $isMatch = ClosureStr::isMatch();

        if ([] !== $filter->names || [] !== $filter->nameRegexes || [] !== $filter->nameGlobs) {
            $matched = false;

            foreach ($filter->names as $name) {
                if (\str_contains($nameFile, $name)) {
                    $matched = true;
                    break;
                }
            }

            if (!$matched) {
                foreach ($filter->nameRegexes as $regex) {
                    if ($isMatch($regex, $nameFile)) {
                        $matched = true;
                        break;
                    }
                }
            }

            if (!$matched) {
                foreach ($filter->nameGlobs as $glob) {
                    if ($isMatch($this->globToRegex($glob), $nameFile)) {
                        $matched = true;
                        break;
                    }
                }
            }

            if (!$matched) {
                return false;
            }
        }

        foreach ($filter->notNames as $name) {
            if (\str_contains($nameFile, $name)) {
                return false;
            }
        }

        foreach ($filter->notNameRegexes as $regex) {
            if ($isMatch($regex, $nameFile)) {
                return false;
            }
        }

        foreach ($filter->notNameGlobs as $glob) {
            if ($isMatch($this->globToRegex($glob), $nameFile)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param string[] $customVcsPatterns
     */
    private function passesPathFilters(string $pathToFile, Filter $filter, array $customVcsPatterns): bool
    {
        $isMatch = ClosureStr::isMatch();

        foreach ($customVcsPatterns as $pattern) {
            if ($isMatch('#' . \preg_quote($pattern, Filter::DELIMITER) . '#', $pathToFile)) {
                return false;
            }
        }

        if ([] !== $filter->paths || [] !== $filter->pathRegexes || [] !== $filter->pathGlobs) {
            $matched = false;

            foreach ($filter->paths as $path) {
                if (\str_contains($pathToFile, $path)) {
                    $matched = true;
                    break;
                }
            }

            if (!$matched) {
                foreach ($filter->pathRegexes as $regex) {
                    if ($isMatch($regex, $pathToFile)) {
                        $matched = true;
                        break;
                    }
                }
            }

            if (!$matched) {
                foreach ($filter->pathGlobs as $glob) {
                    if ($isMatch($this->globToRegex($glob), $pathToFile)) {
                        $matched = true;
                        break;
                    }
                }
            }

            if (!$matched) {
                return false;
            }
        }

        foreach ($filter->notPaths as $path) {
            if (\str_contains($pathToFile, $path)) {
                return false;
            }
        }

        foreach ($filter->notPathRegexes as $regex) {
            if ($isMatch($regex, $pathToFile)) {
                return false;
            }
        }

        foreach ($filter->notPathGlobs as $glob) {
            if ($isMatch($this->globToRegex($glob), $pathToFile)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Converts a glob pattern to a regular expression.
     *
     * Supported wildcards:
     * - `*` matches any sequence of characters
     * - `?` matches any single character
     * - `[abc]` matches any character in the set
     * - `[!abc]` matches any character NOT in the set
     */
    private function globToRegex(string $glob): string
    {
        $regex   = '';
        $len     = \strlen($glob);
        $inClass = false;

        for ($i = 0; $i < $len; $i++) {
            $c = $glob[$i];

            if ($inClass) {
                if (']' === $c) {
                    $inClass = false;
                    $regex .= ']';
                } else {
                    $regex .= $c;
                }
                continue;
            }

            switch ($c) {
                case '*':
                    $regex .= '.*';
                    break;

                case '?':
                    $regex .= '.';
                    break;

                case '[':
                    $inClass = true;
                    $regex  .= '[';
                    // Negated character class: [!abc] → [^abc]
                    if ($i + 1 < $len && '!' === $glob[$i + 1]) {
                        $regex .= '^';
                        $i++;
                    }
                    break;

                case '.':
                case '\\':
                case '(':
                case ')':
                case '{':
                case '}':
                case '+':
                case '^':
                case '$':
                case '|':
                    $regex .= '\\' . $c;
                    break;

                default:
                    $regex .= $c;
                    break;
            }
        }

        return Filter::DELIMITER . '^' . $regex . '$' . Filter::DELIMITER;
    }
}
