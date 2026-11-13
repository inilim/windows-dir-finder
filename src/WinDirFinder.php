<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\Check;
use Inilim\Tool\FS;
use Inilim\Tool\LarStr;
use Inilim\Tool\Obj;
use Inilim\Tool\Path;
use Inilim\Tool\Str;
use Inilim\WinDirFinder\SplFileInfo;
use Inilim\WinDirFinder\Tool;
use Symfony\Component\Process\Process;

/**
 * Поиск файлов и директорий на Windows с использованием команды `dir`.
 *
 * @implements \IteratorAggregate<int,SplFileInfo>
 */
final class WinDirFinder implements \IteratorAggregate, \Countable
{
    public const MODE_FILES_AND_DIRS = 0;
    public const MODE_ONLY_FILES = 1;
    public const MODE_ONLY_DIRS = 2;

    /**
     * Префикс строки-записи в выводе `dir` для матчинга строк файлов и папок:
     *  1. `\s*`                                          — необязательный начальный отступ;
     *  2. `(?:\d{1,2}[.\/]\d{1,2}[.\/]\d{2,4}|\d{4}-\d{2}-\d{2})` — дата (dd.mm.yyyy, dd/mm/yyyy, yyyy-mm-dd);
     *  3. `\s+`                                          — разделитель;
     *  4. `\d{1,2}:\d{2}`                                   — время (H:i или g:i);
     *  5. `(?::\d{2})?`                                     — опциональные секунды (:ss);
     *  6. `\s*`                                          — пробел перед AM/PM;
     *  7. `(?:[AP]M)?`                                      — опциональный индикатор AM/PM;
     *  8. `\s+`                                          — отступ до размера или <DIR>.
     */
    private const SplFileInfo_LINE_PREFIX = '\s*(?:\d{1,2}[.\/]\d{1,2}[.\/]\d{2,4}|\d{4}-\d{2}-\d{2})\s+\d{1,2}:\d{2}(?::\d{2})?\s*(?:[AP]M)?\s+';

    /**
     * @var string[]
     */
    private array $dirs = [];

    private int $mode = self::MODE_FILES_AND_DIRS;
    private bool $ignoreDotFiles = true;

    /**
     * @var array<int,array{regexes:string[],negate:bool}>
     */
    private array $nameFilters = [];

    /**
     * @var \Closure[]
     */
    private array $SplFileInfoFilters = [];

    /**
     * @var null|\Closure(SplFileInfo, SplFileInfo): int
     */
    private ?\Closure $sort = null;

    private bool $reverseSorting = false;

    /**
     * Устанавливает директории для поиска.
     *
     * @param string|string[] $dirs
     */
    function in(string|array $dirs): self
    {
        foreach ((array) $dirs as $dir) {
            if (!\is_string($dir) || '' === $dir) {
                throw Obj::sprintfInvalidArgumentException('Directory path must be a non-empty string.');
            }

            $path = Path::realPath($dir);

            if (null === $path || !FS::isDir($path)) {
                throw Obj::sprintfInvalidArgumentException('Directory does not exist: %s', [$dir]);
            }

            $this->dirs[] = Path::normalize($path);
        }

        return $this;
    }

    /**
     * Ограничивает поиск только файлами.
     */
    function files(): self
    {
        $this->mode = self::MODE_ONLY_FILES;
        return $this;
    }

    /**
     * Ограничивает поиск только директориями.
     */
    function directories(): self
    {
        $this->mode = self::MODE_ONLY_DIRS;
        return $this;
    }

    /**
     * Включает или отключает игнорирование скрытых файлов (начинающихся с точки).
     */
    function ignoreDotFiles(bool $ignore = true): self
    {
        $this->ignoreDotFiles = $ignore;
        return $this;
    }

    /**
     * Добавляет правило совпадения по имени (glob или regex).
     *
     * @param string|string[] $patterns
     */
    function name(string|array $patterns): self
    {
        $this->nameFilters[] = $this->makeNameFilter($patterns, false, false);
        return $this;
    }

    /**
     * Исключает файлы/директории по имени (glob или regex).
     *
     * @param string|string[] $patterns
     */
    function notName(string|array $patterns): self
    {
        $this->nameFilters[] = $this->makeNameFilter($patterns, true, false);
        return $this;
    }

    /**
     * Добавляет правило совпадения по имени с использованием регулярных выражений.
     *
     * @param string|string[] $regexps
     */
    function nameRegex(string|array $regexps): self
    {
        $this->nameFilters[] = $this->makeNameFilter($regexps, false, true);
        return $this;
    }

    /**
     * Исключает файлы/директории по имени с использованием регулярных выражений.
     *
     * @param string|string[] $regexps
     */
    function notNameRegex(string|array $regexps): self
    {
        $this->nameFilters[] = $this->makeNameFilter($regexps, true, true);
        return $this;
    }

    /**
     * Фильтрует по пути (glob или regex).
     *
     * @param string|string[] $patterns
     */
    function path(string|array $patterns): self
    {
        $this->SplFileInfoFilters[] = $this->makePathFilter($patterns, false);
        return $this;
    }

    /**
     * Исключает по пути (glob или regex).
     *
     * @param string|string[] $patterns
     */
    function notPath(string|array $patterns): self
    {
        $this->SplFileInfoFilters[] = $this->makePathFilter($patterns, true);
        return $this;
    }

    /**
     * Фильтрует по пути с использованием регулярных выражений.
     *
     * @param string|string[] $regexps
     */
    function pathRegex(string|array $regexps): self
    {
        $this->SplFileInfoFilters[] = $this->makePathFilter($regexps, false, true);
        return $this;
    }

    /**
     * Исключает по пути с использованием регулярных выражений.
     *
     * @param string|string[] $regexps
     */
    function notPathRegex(string|array $regexps): self
    {
        $this->SplFileInfoFilters[] = $this->makePathFilter($regexps, true, true);
        return $this;
    }

    /**
     * Фильтрует по размеру файла.
     */
    function size(string|int $size): self
    {
        $this->SplFileInfoFilters[] = $this->makeSizeFilter($size);
        return $this;
    }

    /**
     * Фильтрует файлы, измененные после указанной даты.
     */
    function modifiedAfter(\DateTimeInterface|string $date): self
    {
        $dateTime = $this->toDateTime($date);
        $this->SplFileInfoFilters[] = static fn(SplFileInfo $SplFileInfo): bool => null !== $SplFileInfo->modifiedAt
            && $SplFileInfo->modifiedAt > $dateTime;
        return $this;
    }

    /**
     * Фильтрует файлы, измененные до указанной даты.
     */
    function modifiedBefore(\DateTimeInterface|string $date): self
    {
        $dateTime = $this->toDateTime($date);
        $this->SplFileInfoFilters[] = static fn(SplFileInfo $SplFileInfo): bool => null !== $SplFileInfo->modifiedAt
            && $SplFileInfo->modifiedAt < $dateTime;
        return $this;
    }

    /**
     * Фильтрует файлы, измененные в указанном диапазоне дат.
     */
    function modifiedBetween(\DateTimeInterface|string $from, \DateTimeInterface|string $to): self
    {
        $fromDateTime = $this->toDateTime($from);
        $toDateTime = $this->toDateTime($to);
        $this->SplFileInfoFilters[] = static fn(SplFileInfo $SplFileInfo): bool => null !== $SplFileInfo->modifiedAt
            && $SplFileInfo->modifiedAt >= $fromDateTime
            && $SplFileInfo->modifiedAt <= $toDateTime;
        return $this;
    }

    /**
     * Сортирует результаты с помощью пользовательской функции.
     *
     * @param \Closure(SplFileInfo, SplFileInfo): int $callback
     */
    function sort(\Closure $callback): self
    {
        $this->sort = $callback;
        return $this;
    }

    /**
     * Сортирует результаты по имени.
     */
    function sortByName(bool $natural = false): self
    {
        $this->sort = static function (SplFileInfo $a, SplFileInfo $b) use ($natural): int {
            return $natural
                ? \strnatcasecmp($a->filename, $b->filename)
                : \strcasecmp($a->filename, $b->filename);
        };
        return $this;
    }

    /**
     * Сортирует результаты по размеру.
     */
    function sortBySize(): self
    {
        $this->sort = static fn(SplFileInfo $a, SplFileInfo $b): int => ($a->size ?? -1) <=> ($b->size ?? -1);
        return $this;
    }

    /**
     * Сортирует результаты по времени изменения.
     */
    function sortByModifiedTime(): self
    {
        $this->sort = static fn(SplFileInfo $a, SplFileInfo $b): int => ($a->modifiedAt?->getTimestamp() ?? 0)
            <=> ($b->modifiedAt?->getTimestamp() ?? 0);
        return $this;
    }

    /**
     * Инвертирует порядок сортировки.
     */
    function reverseSorting(): self
    {
        $this->reverseSorting = !$this->reverseSorting;
        return $this;
    }

    /**
     * @return \Traversable<int, SplFileInfo>
     */
    function getIterator(): \Traversable
    {
        if (null !== $this->sort || $this->reverseSorting) {
            return \DIClass(\ArrayIterator::class, [$this->resolve()]);
        }

        return $this->yieldEntries();
    }

    function count(): int
    {
        if (null !== $this->sort || $this->reverseSorting) {
            return \count($this->resolve());
        }

        return \iterator_count($this->yieldEntries());
    }

    /**
     * @return SplFileInfo[]
     */
    function toArray(): array
    {
        return $this->resolve();
    }

    /**
     * @return SplFileInfo[]
     */
    function getEntries(): array
    {
        return $this->resolve();
    }

    /**
     * @return SplFileInfo[]
     */
    private function resolve(): array
    {
        $entries = \iterator_to_array($this->yieldEntries(), false);

        if (null !== $this->sort) {
            \usort($entries, $this->sort);
        }

        if ($this->reverseSorting) {
            $entries = \array_reverse($entries);
        }

        return $entries;
    }

    /**
     * @return \Generator<int,SplFileInfo>
     */
    private function yieldEntries(): \Generator
    {
        $dirs = $this->dirs;

        if ([] === $dirs) {
            throw Obj::sprintfLogicException('No directories to search. Call in() first.');
        }

        $outputRegexes = $this->buildOutputRegexes();
        $acceptSplFileInfo = $this->acceptSplFileInfo(...);

        /** @var array<string, true> $seen */
        $seen = [];

        foreach ($dirs as $pathToDir) {
            $output = $this->runDir($pathToDir);
            $output->filter($outputRegexes);
            $this->applyNameFilters($output);

            foreach (\DIClass(DirParser::class)->parse($output, $pathToDir) as $SplFileInfo) {
                $key = \strtolower($SplFileInfo->pathname);

                if (isset($seen[$key])) {
                    continue;
                }

                if (!$acceptSplFileInfo($SplFileInfo)) {
                    continue;
                }

                $seen[$key] = true;

                yield $SplFileInfo;
            }
        }
    }

    /**
     * @return string[]
     */
    private function buildOutputRegexes(): array
    {
        $regexes = [];

        if (self::MODE_ONLY_FILES === $this->mode) {
            // Исключает строки с папками (содержащие <DIR>), оставляя только файлы
            $regexes[] = '/^' . self::SplFileInfo_LINE_PREFIX . '<DIR>\s+.*$/mi';
        } elseif (self::MODE_ONLY_DIRS === $this->mode) {
            // Исключает строки с файлами (содержащие размер-число), оставляя только папки
            $regexes[] = '/^' . self::SplFileInfo_LINE_PREFIX . '\d+\s+.*$/mi';
        }

        if ($this->ignoreDotFiles) {
            // Исключает скрытые файлы/папки, начинающиеся с точки (например, .git, .env)
            $regexes[] = '/^' . self::SplFileInfo_LINE_PREFIX . '(?:<DIR>|\d+)\s+\.[^\r\n]*$/mi';
        }

        return $regexes;
    }

    private function applyNameFilters(Output $output): void
    {
        if ([] === $this->nameFilters) {
            return;
        }

        $filters = $this->nameFilters;
        $isMatch = Str::__asClosure('isMatch');
        /** @var \Closure(string,string): bool $isMatch */
        $trim = LarStr::__asClosure('trim');
        /** @var \Closure(string): string $trim */

        $value = &$output->value;
        $value = (string) \preg_replace_callback(
            // Выделяет префикс строки (дата+время+размер) и захватывает имя файла/папки в конце строки для фильтрации
            '/^(' . self::SplFileInfo_LINE_PREFIX . '(?:<DIR>|\d+)\s+)(.+)$/miu',
            static function (array $m) use ($filters, $isMatch, $trim): string {
                $name = $trim($m[2]);

                if ('' === $name) {
                    return '';
                }

                foreach ($filters as $filter) {
                    $matched = false;

                    foreach ($filter['regexes'] as $regex) {
                        if ($isMatch($regex, $name)) {
                            $matched = true;
                            break;
                        }
                    }

                    if ($filter['negate'] ? $matched : !$matched) {
                        return '';
                    }
                }

                return $m[0];
            },
            $value
        );

        Tool::cleanEmptyLine($value);
        $value = $trim($value);
    }

    /**
     * Проверяет, проходит ли запись все установленные фильтры.
     */
    private function acceptSplFileInfo(SplFileInfo $SplFileInfo): bool
    {
        foreach ($this->SplFileInfoFilters as $filter) {
            if (!$filter($SplFileInfo)) {
                return false;
            }
        }

        return true;
    }

    private function runDir(string $pathToDir): Output
    {
        if ('Windows' !== PHP_OS_FAMILY) {
            throw Obj::sprintfInvalidArgumentException('%s supports Windows only.', [self::class]);
        }

        $flags = '/s /-c /a /t:w';
        $command = \sprintf('dir "%s" %s', $pathToDir, $flags);
        $process = \DIClass(Process::class, [$command, null]);
        $process->setTimeout(null);
        $process->run();

        if (!$process->isSuccessful()) {
            $error = LarStr::trim($process->getErrorOutput());

            if ('' === $error) {
                $error = LarStr::trim($process->getOutput());
            }

            throw Obj::sprintfRuntimeException(
                'DIR command failed for "%s": %s',
                [
                    $pathToDir,
                    '' === $error ? 'unknown error' : $error
                ]
            );
        }

        return \DIClass(Output::class, [$process->getOutput()]);
    }

    /**
     * @param string|string[] $patterns
     * @return array{regexes:string[],negate:bool}
     */
    private function makeNameFilter(string|array $patterns, bool $negate, bool $regexOnly): array
    {
        return [
            'regexes' => $this->compilePatterns($patterns, $regexOnly, 'Name'),
            'negate' => $negate,
        ];
    }

    /**
     * @param string|string[] $patterns
     * @return \Closure(SplFileInfo): bool
     */
    private function makePathFilter(string|array $patterns, bool $negate, bool $regexOnly = false): \Closure
    {
        return $this->makeSplFileInfoMatchFilter($patterns, $negate, $regexOnly, 'path', 'Path');
    }

    /**
     * @param string|string[] $patterns
     * @param 'name'|'path' $field
     * @return \Closure(SplFileInfo): bool
     */
    private function makeSplFileInfoMatchFilter(string|array $patterns, bool $negate, bool $regexOnly, string $field, string $label): \Closure
    {
        $regexes = $this->compilePatterns($patterns, $regexOnly, $label);
        /** @var \Closure(string,string): bool $isMatch */
        $isMatch = Str::__asClosure('isMatch');

        return static function (SplFileInfo $SplFileInfo) use ($regexes, $negate, $field, $isMatch): bool {
            $value = 'name' === $field ? $SplFileInfo->filename : $SplFileInfo->pathname;
            $matched = false;

            foreach ($regexes as $regex) {
                if ($isMatch($regex, $value)) {
                    $matched = true;
                    break;
                }
            }

            return $negate ? !$matched : $matched;
        };
    }

    /**
     * @param string|string[] $patterns
     * @return string[]
     */
    private function compilePatterns(string|array $patterns, bool $regexOnly, string $label): array
    {
        $regexes = [];

        foreach ((array) $patterns as $pattern) {
            if (!\is_string($pattern) || '' === $pattern) {
                throw Obj::sprintfInvalidArgumentException('%s pattern must be a non-empty string.', [$label]);
            }

            if ($regexOnly) {
                $this->assertRegex($pattern);
                $regexes[] = $pattern;
            } else {
                $regexes[] = $this->toRegex($pattern);
            }
        }

        if ([] === $regexes) {
            throw Obj::sprintfInvalidArgumentException('At least one %s pattern is required.', [\strtolower($label)]);
        }

        return $regexes;
    }

    /**
     * @return \Closure(SplFileInfo): bool
     */
    private function makeSizeFilter(string|int $size): \Closure
    {
        if (\is_int($size)) {
            return static fn(SplFileInfo $SplFileInfo): bool => $SplFileInfo->size === $size;
        }

        $expression = LarStr::trim($size);

        if (\str_contains($expression, '..')) {
            [$from, $to] = \explode('..', $expression, 2);
            $from = LarStr::trim($from);
            $to = LarStr::trim($to);
            $min = '' === $from ? null : $this->parseSizeValue($from);
            $max = '' === $to ? null : $this->parseSizeValue($to);

            return static function (SplFileInfo $SplFileInfo) use ($min, $max): bool {
                if (null === $SplFileInfo->size) {
                    return false;
                }

                if (null !== $min && $SplFileInfo->size < $min) {
                    return false;
                }

                if (null !== $max && $SplFileInfo->size > $max) {
                    return false;
                }

                return true;
            };
        }

        // Извлекает оператор сравнения (>=, <=, >, <, ==, =, !=) и числовое значение из строки размера
        if (1 !== \preg_match('/^(>=|<=|>|<|==|=|!=)?\s*(.+)$/', $expression, $m)) {
            throw Obj::sprintfInvalidArgumentException('Invalid size expression: %s', [$size]);
        }

        $operator = '' === $m[1] ? '=' : $m[1];
        $value = $this->parseSizeValue($m[2]);

        return static function (SplFileInfo $SplFileInfo) use ($operator, $value): bool {
            if (null === $SplFileInfo->size) {
                return false;
            }

            return match ($operator) {
                '>' => $SplFileInfo->size > $value,
                '>=' => $SplFileInfo->size >= $value,
                '<' => $SplFileInfo->size < $value,
                '<=' => $SplFileInfo->size <= $value,
                '!=' => $SplFileInfo->size !== $value,
                default => $SplFileInfo->size === $value,
            };
        };
    }

    /**
     * Парсит строковое представление размера в байты.
     */
    private function parseSizeValue(string $value): int
    {
        // Парсит значение размера с опциональным суффиксом (K, M, G, T) и "B" (например, "10M", "1.5 GB")
        if (1 !== \preg_match('/^([0-9]+(?:\.[0-9]+)?)\s*([KMGT]?)(?:B)?$/i', LarStr::trim($value), $m)) {
            throw Obj::sprintfInvalidArgumentException('Invalid size value: %s', [$value]);
        }

        $number = (float) $m[1];
        $suffix = \strtoupper($m[2]);
        $factor = match ($suffix) {
            'K' => 1024,
            'M' => 1024 ** 2,
            'G' => 1024 ** 3,
            'T' => 1024 ** 4,
            default => 1,
        };

        return (int) \round($number * $factor);
    }

    /**
     * Конвертирует строку или DateTimeInterface в DateTimeImmutable.
     */
    private function toDateTime(\DateTimeInterface|string $date): \DateTimeImmutable
    {
        if ($date instanceof \DateTimeImmutable) {
            return $date;
        }

        if ($date instanceof \DateTimeInterface) {
            return \DIClass(\DateTimeImmutable::class)::createFromInterface($date);
        }

        return \DIClass(\DateTimeImmutable::class, [$date]);
    }

    /**
     * Конвертирует glob-паттерн или строку в регулярное выражение.
     */
    private function toRegex(string $pattern): string
    {
        if ($this->looksLikeRegex($pattern)) {
            $this->assertRegex($pattern);
            return $pattern;
        }

        return $this->globToRegex($pattern);
    }

    /**
     * Проверяет валидность регулярного выражения.
     */
    private function assertRegex(string $regex): void
    {
        if (!Check::patternRegex($regex)) {
            throw Obj::sprintfInvalidArgumentException('Invalid regular expression: %s', [$regex]);
        }
    }

    /**
     * Определяет, похожа ли строка на регулярное выражение.
     */
    private function looksLikeRegex(string $pattern): bool
    {
        if ('' === $pattern) {
            return false;
        }

        // Получает предполагаемый разделитель регулярного выражения (первый символ)
        $delimiter = $pattern[0];

        // Если первый символ - буква, цифра или обратный слэш, это не похоже на regex
        if (\ctype_alnum($delimiter) || '\\' === $delimiter) {
            return false;
        }

        // Ищет последнее вхождение разделителя для проверки замкнутости паттерна (например, /.../)
        $last = \strrpos($pattern, $delimiter);

        return false !== $last && $last > 0;
    }

    /**
     * Glob → regex в стиле Symfony Finder:
     *  - `**` — любая глубина (включая пустой сегмент);
     *  - `*`  — любые символы, кроме `/`;
     *  - `?`  — один символ, кроме `/`.
     */
    private function globToRegex(string $pattern): string
    {
        // Экранирует все специальные символы в glob-паттерне для использования в регулярном выражении
        $regex = \preg_quote($pattern, '#');

        // Заменяет экранированные glob-символы на их regex-эквиваленты:
        // \*\* -> .* (любая глубина вложенности)
        // \*   -> [^/]* (любые символы, кроме разделителя путей)
        // \?   -> [^/] (один любой символ, кроме разделителя путей)
        $regex = \str_replace(
            ['\*\*', '\*', '\?'],
            ['.*', '[^/]*', '[^/]'],
            $regex
        );

        // Оборачивает результат в границы строки и разделители регулярного выражения
        return '#^' . $regex . '$#';
    }
}