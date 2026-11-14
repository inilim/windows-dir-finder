<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\LarStr;
use Inilim\Tool\Str;
use Inilim\Tool\VD;
use Inilim\WinDirFinder\Tool;

/**
 * @internal \Inilim\WinDirFinder
 */
class PrepareOutput
{
    private const
        DIR_SEP = '/'
        // 
    ;

    /**
     * @return \Generator<int,string>
     */
    function tagDirIterator_v1(Output $output, bool $lazyClear = false): \Generator
    {
        $fiber = new \Fiber(static function (Output $output, bool $lazyClear) {
            $curOutput = &$output->value;
            $offsetCorrection = 0; // Суммарное изменение длины

            \preg_replace_callback(
                '/<dir>(.*?)<\/dir>/s',
                static function (array $match) use (&$curOutput, &$offsetCorrection, $lazyClear): string {
                    $len = \strlen($match[0][0]);
                    // Применяем коррекцию к "сырому" смещению
                    $start_pos = $match[0][1] + $offsetCorrection;
                    /** @var int $start_pos */

                    if ($lazyClear) {
                        if ($start_pos >= 0 && $start_pos + $len <= \strlen($curOutput)) {
                            $curOutput = \substr_replace($curOutput, '', $start_pos, $len);
                        }
                        // Мы удалили $len байт — все последующие смещения уменьшатся на $len
                        $offsetCorrection -= $len;
                    }

                    // $match[1] всегда [string, offset] благодаря PREG_OFFSET_CAPTURE
                    $tagDir = $match[1][0];
                    /** @var string $tagDir */

                    // Потребитель может вернуть true через $gen->send(true),
                    // чтобы удалить полученный результат из output
                    $shouldDelete = \Fiber::suspend($tagDir);

                    if (!$lazyClear && true === $shouldDelete) {
                        if ($start_pos >= 0 && $start_pos + $len <= \strlen($curOutput)) {
                            $curOutput = \substr_replace($curOutput, '', $start_pos, $len);
                        }
                        $offsetCorrection -= $len;
                    }

                    return '';
                },
                $curOutput,
                flags: \PREG_OFFSET_CAPTURE
            );
        });

        $tagDir = $fiber->start($output, $lazyClear);

        while (!$fiber->isTerminated()) {
            // Пробрасываем решение потребителя внутрь фибры
            $shouldDelete = yield $tagDir;
            $tagDir = $fiber->resume($shouldDelete);
        }
    }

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
            ['/^(\d+)\sfile\(s\)\s+(\d+).*$/mi', '<fc>${1}<fc/><fts>${2}</fts></dir>'];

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

    /**
     * Применяет дополнительные регулярные выражения фильтрации к выводу.
     *
     * @param string[] $regexes
     */
    function applyRegexFilters(Output $output, array $regexes): void
    {
        if ([] === $regexes) {
            return;
        }

        $value = &$output->value;
        $value = (string) \preg_replace($regexes, '', $value);
        Tool::cleanEmptyLine($value);
        $value = LarStr::trim($value);
    }
}
