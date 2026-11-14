<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\LarStr;
use Inilim\Tool\Str;
use Inilim\Tool\VD;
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
     * @return \Generator<int,($lazyClear is true ? string : array{0:string,1:\Closure})>
     */
    function tagDirIterator(Output $output, bool $lazyClear = false): \Generator
    {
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
     * Если $lazyClear === true, удаляет элемент из $dirBlock сразу.
     * Если $lazyClear === false, возвращает [string $entryContent, \Closure $remove].
     *
     * @return \Generator<int,($lazyClear is true ? string : array{0:string,1:\Closure})>
     */
    function entryIterator(string &$dirBlock, bool $lazyClear = false): \Generator
    {
        $offset = 0;

        while (\preg_match(
            '/<e>(.*?)<\/e>/s',
            $dirBlock,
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
                // Удаляем сразу, колбэк не нужен.
                $dirBlock = \substr_replace($dirBlock, '', $fullOffset, $len);
                $offset = $fullOffset;
                yield $entryContent;
                continue;
            }

            // Ищем следующий тег начиная ПОСЛЕ текущего.
            $offset = $fullOffset + $len;

            $deleted = false;
            $active = true;

            $remove = static function () use (
                &$dirBlock,
                $fullOffset,
                $len,
                &$deleted,
                &$active
            ): void {
                if (!$active || $deleted) {
                    return;
                }
                if ($fullOffset < 0 || $fullOffset + $len > \strlen($dirBlock)) {
                    return;
                }
                $dirBlock = \substr_replace($dirBlock, '', $fullOffset, $len);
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

    function createTags(Output $output): void
    {
        $value = &$output->value;

        $value = Str::unixNewLines($value, "\n");
        $value = LarStr::trim($value);
        $value = \strtr($value, ['\\' => self::DIR_SEP]);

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
            ['/^Directory\sof\s(.*)$/m', '<dir><ptd>${1}</ptd>'];

        $regexes[] =
            // 3 File(s)           3441 bytes
            // to
            // <fc>3</fc><fts>3441</fts><dir/>
            ['/^(\d+)\sfile\(s\)\s+(\d+).*$/mi', '<fc>${1}</fc><fts>${2}</fts></dir>'];

        $regexes[] =
            // </s> name-file.format
            // to
            // </s><n>name-file.format</n>
            ['/<\/s>\s{1}(.*)$/m', '</s><n>${1}</n>'];

        $regexes[] =
            // <is-dir/> name-dir
            // to
            // <is-dir/><n>name-dir</n>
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

        $value = \preg_replace(
            \array_column($regexes, 0),
            \array_column($regexes, 1),
            $value
        );

        Tool::cleanEmptyLine($value);
        $value = LarStr::trim($value);
    }
}