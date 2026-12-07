<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\LarStr;
use Inilim\Tool\Str;
use Inilim\WinDirFinder\Mode;
use Inilim\WinDirFinder\PrepareMode;
use Inilim\WinDirFinder\Tool;

/**
 * [warn] LLM в этом классе комментарии не удаляем, если явно об этом не просить
 * [warn] regex глобальный модификатор "u" запрещен
 * [warn] regex "\s" запрещен, он может игнорировать глобальный модификатор "m"
 * @internal \Inilim\WinDirFinder
 */
class PrepareOutput
{
    private const
        DIR_SEP = '/',
        EOL = "\n"
        // 
    ;

    /**
     * Если $lazyClear === true, удаляет элемент <dir> сразу.
     * 
     * @return \Generator<int,($lazyClear is true ? string : array{0:string,1:\Closure})>
     */
    function tagDirIterator(Output $output, bool $lazyClear = false): \Generator
    {
        if (!($output->prepare_mode & PrepareMode::CREATE_TAGS)) {
            throw new \LogicException('Output tags must be created before iterating directories.');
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
                // Удаляем сразу, как раньше. Колбэк - noop, тег уже удалён.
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

            // После resume: колбэк гасим, чтобы случайный вызов "позже"
            // не испортил текущее состояние.
            $active = false;

            // Если тег был удалён - следующий поиск начинаем с его позиции:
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
            return $output->count_files;
        }

        if (!($output->prepare_mode & PrepareMode::LAST_INFORMATION)) {
            throw new \LogicException('Last information must be extracted before calculating total files.');
        }

        if ($output->mode & Mode::ONLY_DIRS) {
            throw new \LogicException('Cannot calculate total files when the finder is configured to search directories only.');
        }

        $lastInformation = $output->last_information;

        if (null === $lastInformation || '' === $lastInformation) {
            throw new \LogicException('Last information is not available for total files calculation.');
        }

        if (!\preg_match('/files\h(\d+)/', $lastInformation, $match)) {
            throw new \LogicException('Unable to determine total files from the DIR output.');
        }

        $output->prepare_mode |= PrepareMode::TOTAL_FILES;
        $output->count_files = (int) $match[1];

        return $output->count_files;
    }

    function totalDirs(Output $output): int
    {
        if ($output->prepare_mode & PrepareMode::TOTAL_DIRS) {
            return $output->count_dirs;
        }

        if (!($output->prepare_mode & PrepareMode::LAST_INFORMATION)) {
            throw new \LogicException('Last information must be extracted before calculating total directories.');
        }

        if ($output->mode & Mode::ONLY_FILES) {
            throw new \LogicException('Cannot calculate total directories when the finder is configured to search files only.');
        }

        $lastInformation = $output->last_information;

        if (null === $lastInformation || '' === $lastInformation) {
            throw new \RuntimeException('Last information is not available for total directories calculation.');
        }

        if (!\preg_match('/dirs\h(\d+)/', $lastInformation, $match)) {
            throw new \RuntimeException('Unable to determine total directories from the DIR output.');
        }

        $output->prepare_mode |= PrepareMode::TOTAL_DIRS;
        $output->count_dirs = (int) $match[1];

        return $output->count_dirs;
    }

    function totalEntries(Output $output): int
    {
        if ($output->prepare_mode & PrepareMode::TOTAL_ENTRIES) {
            return $output->count_entries;
        }

        if (!($output->prepare_mode & PrepareMode::LAST_INFORMATION)) {
            throw new \LogicException('Last information must be extracted before calculating total entries.');
        }

        $total = 0;

        if (!($output->mode & Mode::ONLY_DIRS)) {
            $total += ($output->prepare_mode & PrepareMode::TOTAL_FILES)
                ? $output->count_files
                : $this->totalFiles($output);
        }

        if (!($output->mode & Mode::ONLY_FILES)) {
            $total += ($output->prepare_mode & PrepareMode::TOTAL_DIRS)
                ? $output->count_dirs
                : $this->totalDirs($output);
        }

        $output->prepare_mode |= PrepareMode::TOTAL_ENTRIES;
        $output->count_entries = $total;

        return $total;
    }

    function createTags(Output $output): void
    {
        if ($output->prepare_mode & PrepareMode::CREATE_TAGS) {
            return;
        }

        if (!($output->prepare_mode & PrepareMode::FIRST)) {
            throw new \LogicException('First output preparation must be completed before creating tags.');
        }

        $output->prepare_mode |= PrepareMode::CREATE_TAGS;

        $value = &$output->value;

        $regexes = [];

        // cleanup Очищает вывод команды dir от служебной информации (заголовки томов, итоги и т.д.).

        // Удаляет начальные пробелы в каждой строке
        $regexes[] = ['/^\h+/m', ''];

        $regexes[] =
            // 13.11.2026  12:12    <DIR> .
            // 13.11.2026  12:12    <DIR> ..
            // to
            // 
            ['/^.*\h+<dir>\h+\.+\h*$/mi', ''];



        // set tags

        // list dates
        // 10.11.2026  09:21
        // 2018-08-25  23:07
        // 05/30/2016 06:22 PM
        // 05/07/2016 02:58 AM

        // Дата и время файл START

        $regexes[] =
            // 10.11.2026  09:21               559
            // to
            // <dt>2026-11-13 12:12:00</dt><s>559</s>
            // [warn] формат даты может быть изменен
            ['/^(\d{2})\.(\d{2})\.(\d{4})\h+(\d{2}:\d{2})\h+(\d+)/m', '<dt>${3}-${2}-${1} ${4}:00</dt><s>${5}</s>'];

        $regexes[] =
            // 2018-08-25  23:07               559
            // to
            // <dt>2026-11-13 12:12:00</dt><s>559</s>
            ['/^(\d{4})-(\d{2})-(\d{2})\h+(\d{2}:\d{2})\h+(\d+)/m', '<dt>${1}-${2}-${3} ${4}:00</dt><s>${5}</s>'];

        $regexes[] =
            // 05/30/2016 06:22 PM               559
            // 05/30/2016 06:22 AM               559
            // to
            // <dt>2026-11-13 12:12:00</dt><s>559</s>
            ['/^(\d{2})\/(\d{2})\/(\d{4})\h+(\d{2}:\d{2})\h[A-Z]{2}\h+(\d+)/m', '<dt>${3}-${1}-${2} ${4}:00</dt><s>${5}</s>'];

        // Дата и время файл END


        // Дата и время папка START

        $regexes[] =
            // 13.11.2026  12:12    <DIR>
            // to
            // <dt>2026-11-13 12:12:00</dt><is-dir/>
            ['/^(\d{2})\.(\d{2})\.(\d{4})\h+(\d{2}:\d{2})\h+<dir>/mi', '<dt>${3}-${2}-${1} ${4}:00</dt><is-dir/>'];

        $regexes[] =
            // 2018-08-25  23:07    <DIR>
            // to
            // <dt>2026-11-13 12:12:00</dt><is-dir/>
            ['/^(\d{4})-(\d{2})-(\d{2})\h+(\d{2}:\d{2})\h+<dir>/mi', '<dt>${1}-${2}-${3} ${4}:00</dt><is-dir/>'];

        $regexes[] =
            // 05/30/2016 06:22 PM    <DIR>
            // 05/30/2016 06:22 AM    <DIR>
            // to
            // <dt>2026-11-13 12:12:00</dt><is-dir/>
            ['/^(\d{2})\/(\d{2})\/(\d{4})\h+(\d{2}:\d{2})\h+<dir>/mi', '<dt>${3}-${1}-${2} ${4}:00</dt><is-dir/>'];

        // Дата и время папка END

        $regexes[] =
            // Directory of D:/aicoder-projects/projects/windows-dir-finder
            // to
            // <dir><ptd>D:/aicoder-projects/projects/windows-dir-finder</ptd>

            // INFO подстрока "Directory of" может быть на любом языке
            ['/^.+([A-Z]:.*)$/m', '<dir><ptd>${1}</ptd>'];

        // $value = \preg_replace(
        //     \array_column($regexes, 0),
        //     \array_column($regexes, 1),
        //     $value
        // );
        // VD::de($value);

        // �ᥣ� 䠩���:
        // 4724 䠩���       26033678 ����
        // 1823 �����     98241851392 ���� ᢮�����

        $regexes[] =
            // 3 File(s)           3441 bytes
            // to
            // <fc>3</fc><fts>3441</fts><dir/>

            // INFO язык тоже может менятся
            // INFO этой регуляркой мы задиваем тех информацию в конце
            // ['/^(\d+)\hfile\(s\)\h+(\d+).*$/mi', '<fc>${1}</fc><fts>${2}</fts></dir>']; // old version
            ['/^(\d+)\h.*?\h+(\d+).*$/m', '<fc>${1}</fc><fts>${2}</fts></dir>'];

        // $value = \preg_replace(
        //     \array_column($regexes, 0),
        //     \array_column($regexes, 1),
        //     $value
        // );
        // VD::de($value);

        $regexes[] =
            // </s> name-file.format
            // to
            // </s><n>name-file.format</n>
            // INFO \h{1} константа, между размером файла и именем один пробел. Но это не гарантия
            ['/<\/s>\h{1}(.*?)$/m', '</s><n>${1}</n>'];



        $regexes[] =
            // <is-dir/> name-dir
            // to
            // <is-dir/><n>name-dir</n>

            // INFO \h{10} константа, между <DIR> и именем выравнивающие пробелы. Но это не гарантия.
            ['/<is-dir\/>\h{10}(.*)$/m', '<is-dir/><n>${1}</n>'];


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
        // VD::de($value);

        Tool::cleanEmptyLine($value);
        $value = LarStr::trim($value);
    }

    function first(Output $output): void
    {
        if ($output->prepare_mode & PrepareMode::FIRST) {
            return;
        }

        $output->prepare_mode |= PrepareMode::FIRST;

        $value = &$output->value;

        $value = Str::unixNewLines($value, self::EOL);
        $value = LarStr::trim($value);
        $value = \strtr($value, ['\\' => self::DIR_SEP]);
    }

    function lastInformation(Output $output): void
    {
        if ($output->prepare_mode & PrepareMode::LAST_INFORMATION) {
            return;
        }

        if (!($output->prepare_mode & PrepareMode::FIRST)) {
            throw new \LogicException('First output preparation must be completed before extracting last information.');
        }

        $output->prepare_mode |= PrepareMode::LAST_INFORMATION;

        $value = &$output->value;

        // Тех данные

        \preg_match('/<\/dir>((?:(?!<dir>).)*?)$/s', $value, $last_information);

        $last_information = $last_information[1] ?? null;

        // VD::de();
        if (null !== $last_information) {
            $len = \strlen($last_information);
            $value = \substr_replace($value, '', -$len, $len);
            $value = LarStr::rtrim($value);

            $last_information = Str::replaceFirst('<fc>', 'files ', $last_information);
            $last_information = Str::replaceFirst('<fc>', 'dirs ', $last_information);

            $last_information = \strtr($last_information, [
                '</dir>' => '',
                '</fc>' => ' ',
                '<fts>' => 'bytes ',
                '</fts>' => '',
            ]);
        }

        $output->last_information = $last_information;
    }
}
