<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\LarStr;
use Inilim\Tool\Obj;
use Inilim\Tool\Str;
use Inilim\Tool\VD;
use Inilim\WinDirFinder\Mode;
use Inilim\WinDirFinder\PrepareMode;
use Inilim\WinDirFinder\Tool;

/**
 * INFO LLM в этом классе комментарии не удаляем
 * @internal \Inilim\WinDirFinder
 */
class PrepareOutput
{
    private const
        DIR_SEP = '/'
        // 
    ;

    /**
     * Если $lazyClear === true, удаляет элемент <dir> сразу.
     * @return \Generator<int,($lazyClear is true ? string : array{0:string,1:\Closure})>
     */
    function tagDirIterator(Output $output, bool $lazyClear = false): \Generator
    {
        if (!($output->prepare_mode & PrepareMode::CREATE_TAGS)) {
            throw Obj::sprintfLogicException('TODO');
        }

        $offset = 0;
        $value  = &$output->value;

        while (\preg_match(
            '/<dir>(.*?)<\/dir>/s',
            $value,
            $match,
            \PREG_OFFSET_CAPTURE,
            $offset
        )) {
            [$fullText, $fullOffset] = $match[0];
            /**
             * @var string $fullText
             * @var int $fullOffset
             */
            $tagDir = $match[1][0];
            $len    = \strlen($fullText);

            if ($lazyClear) {
                // Удаляем сразу, как раньше. Колбэк — noop, тег уже удалён.
                $value  = \substr_replace($value, '', $fullOffset, $len);
                $offset = $fullOffset;

                yield $tagDir;
                continue;
            }

            // Ищем следующий тег начиная ПОСЛЕ текущего, чтобы не зациклиться.
            $offset = $fullOffset + $len;

            $deleted = false;
            $active  = true;

            $remove = static function () use (
                &$value,
                $fullOffset,
                $len,
                &$deleted,
                &$active
            ): void {
                // Колбэк живёт только пока генератор стоит на этой итерации,
                // и только пока тег не удалён.
                if (!$active || $deleted) {
                    return;
                }
                // Страховка от битых смещений.
                if ($fullOffset < 0 || $fullOffset + $len > \strlen($value)) {
                    return;
                }
                $value   = \substr_replace($value, '', $fullOffset, $len);
                $deleted = true;
            };

            yield [$tagDir, $remove];
            $remove = null;

            // После resume: колбэк гасим, чтобы случайный вызов «позже»
            // не испортил текущее состояние.
            $active = false;

            // Если тег был удалён — следующий поиск начинаем с его позиции:
            // там теперь то, что шло сразу после него.
            if ($deleted) {
                $offset = $fullOffset;
            }
        } // while

        // Удаление в цикле оставляет много пустых строк
        Tool::cleanEmptyLine($value);
    }

    /**
     * Итерирует по элементам <e>...</e> внутри блока <dir>...</dir>.
     * Если $lazyClear === true, удаляет элемент из $tagDir сразу.
     *
     * @return \Generator<int,($lazyClear is true ? string : array{0:string,1:\Closure})>
     */
    function tagEntryIterator(string &$tagDir, bool $lazyClear = false): \Generator
    {
        $offset = 0;

        while (\preg_match(
            '/<e>(.*?)<\/e>/s',
            $tagDir,
            $match,
            \PREG_OFFSET_CAPTURE,
            $offset
        )) {
            [$fullText, $fullOffset] = $match[0];
            /**
             * @var string $fullText
             * @var int $fullOffset
             */
            $entryContent = $match[1][0];
            $len = \strlen($fullText);

            if ($lazyClear) {
                $tagDir = \substr_replace($tagDir, '', $fullOffset, $len);
                $offset = $fullOffset;
                yield $entryContent;
                continue;
            }

            // Ищем следующий тег начиная ПОСЛЕ текущего.
            $offset = $fullOffset + $len;

            $deleted = false;
            $active = true;

            $remove = static function () use (
                &$tagDir,
                $fullOffset,
                $len,
                &$deleted,
                &$active
            ): void {
                if (!$active || $deleted) {
                    return;
                }
                if ($fullOffset < 0 || $fullOffset + $len > \strlen($tagDir)) {
                    return;
                }
                $tagDir = \substr_replace($tagDir, '', $fullOffset, $len);
                $deleted = true;
            };

            yield [$entryContent, $remove];
            $remove = null;
            $active = false;

            if ($deleted) {
                $offset = $fullOffset;
            }
        }
    }

    function totalFiles(Output $output): int
    {
        if ($output->prepare_mode & PrepareMode::TOTAL_FILES) {
            throw Obj::sprintfLogicException('TODO');
        }

        if (!($output->prepare_mode & PrepareMode::LAST_INFORMATION)) {
            throw Obj::sprintfLogicException('TODO');
        }

        if ($output->mode & Mode::ONLY_DIRS) {
            throw Obj::sprintfLogicException('TODO');
        }

        $output->prepare_mode |= PrepareMode::TOTAL_FILES;
        // 2093 File(s)

        \preg_match('/(\d+)\s+File\(s\)/i', $output->value, $match);

        VD::de($match);
        // TODO
    }

    function totalDirs(Output $output): int
    {
        if ($output->prepare_mode & PrepareMode::TOTAL_DIRS) {
            throw Obj::sprintfLogicException('TODO');
        }

        if (!($output->prepare_mode & PrepareMode::LAST_INFORMATION)) {
            throw Obj::sprintfLogicException('TODO');
        }

        if ($output->mode & Mode::ONLY_FILES) {
            throw Obj::sprintfLogicException('TODO');
        }

        $output->prepare_mode |= PrepareMode::TOTAL_DIRS;

        // 230 Dir(s)
        \preg_match('/(\d+)\s+Dir\(s\)/i', $output->value, $match);

        VD::de($match);
        // TODO
    }

    function totalEntries(Output $output): int
    {
        if ($output->prepare_mode & PrepareMode::TOTAL_ENTRIES) {
            throw Obj::sprintfLogicException('TODO');
        }

        if (!($output->prepare_mode & PrepareMode::LAST_INFORMATION)) {
            throw Obj::sprintfLogicException('TODO');
        }
        $output->prepare_mode |= PrepareMode::TOTAL_ENTRIES;

        $total = 0;

        // TODO
    }

    function createTags(Output $output): void
    {
        if (!($output->prepare_mode & PrepareMode::FIRST)) {
            throw Obj::sprintfLogicException('TODO');
        }

        if ($output->prepare_mode & PrepareMode::CREATE_TAGS) {
            throw Obj::sprintfLogicException('TODO');
        }

        $output->prepare_mode |= PrepareMode::CREATE_TAGS;

        $value = &$output->value;

        // 

        $regexes = [];

        // cleanup Очищает вывод команды dir от служебной информации (заголовки томов, итоги и т.д.).

        // Удаляет начальные пробелы в каждой строке
        $regexes[] = ['/^\s+/m', ''];

        $regexes[] =
            // 13.11.2026  12:12    <DIR> .
            // 13.11.2026  12:12    <DIR> ..
            // to
            // 
            ['/^.*\s+<dir>\s+\.+\s*$/mi', ''];

        // if ($output->mode & Mode::ONLY_DIRS) {
        //     // Удаляет итоговую строку вида и в каждом блоке "    7 File(s)      61334 bytes"
        //     $regexes[] = [\sprintf(
        //         '/^\d+\s+(?:%s).*$/mi',
        //         \preg_quote('File(s)', self::DIR_SEP)
        //     ), ''];
        // }

        // if ($output->mode & Mode::ONLY_FILES) {
        //     // Удаляет итоговую строку вида "   15 Dir(s)  152400809984 bytes free"
        //     $regexes[] = [\sprintf(
        //         '/^\d+\s+(?:%s).*$/mi',
        //         \preg_quote('Dir(s)', self::DIR_SEP)
        //     ), ''];
        // }

        // Удаляет строку заголовка итогов вида "Total Files Listed:"
        // $regexes[] = [\sprintf(
        //     '/^(?:%s).*$/mi',
        //     \preg_quote('Total Files', self::DIR_SEP)
        // ), ''];

        // Удаляет строку серийного номера тома вида "Volume Serial Number is 823A-1B19"
        // $regexes[] = [\sprintf(
        //     '/^(?:%s).*$/mi',
        //     \preg_quote('Volume Serial', self::DIR_SEP)
        // ), ''];

        // Удаляет строку имени тома вида "Volume in drive D is Новый том"
        // $regexes[] = [\sprintf(
        //     '/^(?:%s).*$/mi',
        //     \preg_quote('Volume in drive', self::DIR_SEP)
        // ), ''];


        // set tags

        $regexes[] =
            // 10.11.2026  09:21               559
            // to
            // <dt>2026-11-13 12:12:00</dt><s>559</s>
            ['/^(\d{2})\.(\d{2})\.(\d{4})\s+(\d{2}:\d{2})\s+(\d+)/m', '<dt>${3}-${2}-${1} ${4}:00</dt><s>${5}</s>'];

        $regexes[] =
            // 13.11.2026  12:12    <DIR>
            // to
            // <dt>2026-11-13 12:12:00</dt><is-dir/>
            ['/^(\d{2})\.(\d{2})\.(\d{4})\s+(\d{2}:\d{2})\s+<dir>/mi', '<dt>${3}-${2}-${1} ${4}:00</dt><is-dir/>'];
        $regexes[] =
            // Directory of D:/aicoder-projects/projects/windows-dir-finder
            // to
            // <dir><ptd>D:/aicoder-projects/projects/windows-dir-finder</ptd>
            ['/^Directory\sof\s(.*)$/mi', '<dir><ptd>${1}</ptd>'];

        $regexes[] =
            // 3 File(s)           3441 bytes
            // to
            // <fc>3</fc><fts>3441</fts><dir/>
            ['/^(\d+)\sfile\(s\)\s+(\d+).*$/mi', '<fc>${1}</fc><fts>${2}</fts></dir>'];

        $regexes[] =
            // </s> name-file.format
            // to
            // </s><n>name-file.format</n>
            // INFO \s{1} константа, между размером файла и именем один пробел. Но это не гарантия
            ['/<\/s>\s{1}(.*)$/m', '</s><n>${1}</n>'];

        $regexes[] =
            // <is-dir/> name-dir
            // to
            // <is-dir/><n>name-dir</n>
            // INFO \s{10} константа, между <DIR> и именем выравнивающие пробелы. Но это не гарантия.
            ['/<is-dir\/>\s{10}(.*)$/m', '<is-dir/><n>${1}</n>'];

        $regexes[] =
            // <dt>2026-11-13 17:54:00</dt><s>2134016</s><n>message.sqlite</n>
            // to
            // <e><dt>2026-11-13 17:54:00</dt><s>2134016</s><n>message.sqlite</n></e>
            ['/(<dt>.*?<\/n>)/s', '<e>${1}</e>'];

        // <e> - entry
        // <dt> - datetime
        // <n> - name file or dir
        // <s> - size file bytes
        // <fc> - files count
        // <fts> - files total size bytes
        // <ptd> - path to dir
        // <dir> - dir block entries

        $value = \preg_replace(
            \array_column($regexes, 0),
            \array_column($regexes, 1),
            $value
        );

        Tool::cleanEmptyLine($value);
        $value = LarStr::trim($value);
    }

    function first(Output $output): void
    {
        if ($output->prepare_mode & PrepareMode::FIRST) {
            throw Obj::sprintfLogicException('TODO');
        }

        $output->prepare_mode |= PrepareMode::FIRST;

        $value = &$output->value;

        $value = Str::unixNewLines($value, "\n");
        $value = LarStr::trim($value);
        $value = \strtr($value, ['\\' => self::DIR_SEP]);
    }

    function lastInformation(Output $output): void
    {
        if (!($output->prepare_mode & PrepareMode::FIRST)) {
            throw Obj::sprintfLogicException('TODO');
        }

        if ($output->prepare_mode & PrepareMode::LAST_INFORMATION) {
            throw Obj::sprintfLogicException('TODO');
        }

        $output->prepare_mode |= PrepareMode::LAST_INFORMATION;

        $value = &$output->value;

        // Тех данные, последние 3 строки

        $last_information = Tool::lastNLines($value, 3, "\n");
        if (null !== $last_information) {
            $len = \strlen($last_information);
            $value = \substr_replace($value, '', -$len, $len);
            $value = LarStr::rtrim($value);
        }

        $output->last_information = $last_information;
    }
}
