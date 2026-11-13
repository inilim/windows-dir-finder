<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\Check;
use Inilim\Tool\FS;
use Inilim\Tool\LarStr;
use Inilim\Tool\Obj;
use Inilim\Tool\Path;
use Inilim\Tool\Str;
use Symfony\Component\Process\Process;

/**
 * @implements \IteratorAggregate<int,Entry>
 */
final class WinDirFinder implements \IteratorAggregate, \Countable
{
    private const ENTRY_LINE_PREFIX = '\s*(?:\d{1,2}[.\/]\d{1,2}[.\/]\d{2,4}|\d{4}-\d{2}-\d{2})\s+\d{1,2}:\d{2}(?::\d{2})?\s*(?:[AP]M)?\s+';

    /**
     * @var string[]
     */
    private array $roots = [];

    private ?bool $filesOnly = null;

    private bool $ignoreDotFiles = true;

    /**
     * Фильтры имени (применяются к строкам output DIR до полного парсинга).
     *
     * @var array<int,array{regexes:string[],negate:bool}>
     */
    private array $nameFilters = [];

    /**
     * Фильтры уровня Entry (применяются к уже созданным Entry).
     *
     * @var \Closure(Entry): bool[]
     */
    private array $entryFilters = [];

    /**
     * @var null|\Closure(Entry, Entry): int
     */
    private ?\Closure $sort = null;

    private bool $reverseSorting = false;

    /**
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

            $this->roots[] = Path::normalize($path);
        }

        return $this;
    }

    function files(): self
    {
        $this->filesOnly = true;

        return $this;
    }

    function directories(): self
    {
        $this->filesOnly = false;

        return $this;
    }

    function ignoreDotFiles(bool $ignore = true): self
    {
        $this->ignoreDotFiles = $ignore;

        return $this;
    }

    /**
     * @param string|string[] $patterns
     */
    function name(string|array $patterns): self
    {
        $this->nameFilters[] = $this->makeNameFilter($patterns, false, false);

        return $this;
    }

    /**
     * @param string|string[] $patterns
     */
    function notName(string|array $patterns): self
    {
        $this->nameFilters[] = $this->makeNameFilter($patterns, true, false);

        return $this;
    }

    /**
     * @param string|string[] $regexps
     */
    function nameRegex(string|array $regexps): self
    {
        $this->nameFilters[] = $this->makeNameFilter($regexps, false, true);

        return $this;
    }

    /**
     * @param string|string[] $regexps
     */
    function notNameRegex(string|array $regexps): self
    {
        $this->nameFilters[] = $this->makeNameFilter($regexps, true, true);

        return $this;
    }

    /**
     * @param string|string[] $patterns
     */
    function path(string|array $patterns): self
    {
        $this->entryFilters[] = $this->makePathFilter($patterns, false);

        return $this;
    }

    /**
     * @param string|string[] $patterns
     */
    function notPath(string|array $patterns): self
    {
        $this->entryFilters[] = $this->makePathFilter($patterns, true);

        return $this;
    }

    /**
     * @param string|string[] $regexps
     */
    function pathRegex(string|array $regexps): self
    {
        $this->entryFilters[] = $this->makePathFilter($regexps, false, true);

        return $this;
    }

    /**
     * @param string|string[] $regexps
     */
    function notPathRegex(string|array $regexps): self
    {
        $this->entryFilters[] = $this->makePathFilter($regexps, true, true);

        return $this;
    }

    function size(string|int $size): self
    {
        $this->entryFilters[] = $this->makeSizeFilter($size);

        return $this;
    }

    function modifiedAfter(\DateTimeInterface|string $date): self
    {
        $dateTime = self::toDateTime($date);

        $this->entryFilters[] = static fn(Entry $entry): bool => null !== $entry->modifiedAt
            && $entry->modifiedAt > $dateTime;

        return $this;
    }

    function modifiedBefore(\DateTimeInterface|string $date): self
    {
        $dateTime = self::toDateTime($date);

        $this->entryFilters[] = static fn(Entry $entry): bool => null !== $entry->modifiedAt
            && $entry->modifiedAt < $dateTime;

        return $this;
    }

    function modifiedBetween(\DateTimeInterface|string $from, \DateTimeInterface|string $to): self
    {
        $fromDateTime = self::toDateTime($from);
        $toDateTime = self::toDateTime($to);

        $this->entryFilters[] = static fn(Entry $entry): bool => null !== $entry->modifiedAt
            && $entry->modifiedAt >= $fromDateTime
            && $entry->modifiedAt <= $toDateTime;

        return $this;
    }

    /**
     * @param \Closure(Entry, Entry): int $callback
     */
    function sort(\Closure $callback): self
    {
        $this->sort = $callback;

        return $this;
    }

    function sortByName(bool $natural = false): self
    {
        $this->sort = static function (Entry $a, Entry $b) use ($natural): int {
            return $natural
                ? \strnatcasecmp($a->name, $b->name)
                : \strcasecmp($a->name, $b->name);
        };

        return $this;
    }

    function sortBySize(): self
    {
        $this->sort = static fn(Entry $a, Entry $b): int => ($a->size ?? -1) <=> ($b->size ?? -1);

        return $this;
    }

    function sortByModifiedTime(): self
    {
        $this->sort = static fn(Entry $a, Entry $b): int => ($a->modifiedAt?->getTimestamp() ?? 0)
            <=> ($b->modifiedAt?->getTimestamp() ?? 0);

        return $this;
    }

    function reverseSorting(): self
    {
        $this->reverseSorting = !$this->reverseSorting;

        return $this;
    }

    function getIterator(): \Traversable
    {
        return \DIClass(\ArrayIterator::class, [$this->resolve()]);
    }

    function count(): int
    {
        return \count($this->resolve());
    }

    /**
     * @return Entry[]
     */
    function toArray(): array
    {
        return $this->resolve();
    }

    /**
     * @return Entry[]
     */
    function getEntries(): array
    {
        return $this->resolve();
    }

    /**
     * @return Entry[]
     */
    private function resolve(): array
    {
        /** @var string[] $roots */
        $roots = $this->roots;

        if ([] === $roots) {
            $cwd = \getcwd();

            if (false === $cwd) {
                throw Obj::sprintfRuntimeException('Unable to determine current directory.');
            }

            $roots[] = Path::normalize($cwd);
        }

        /** @var string[] $outputRegexes */
        $outputRegexes = $this->buildOutputRegexes();
        $acceptEntry = $this->acceptEntry(...);

        /** @var Entry[] $entries */
        $entries = [];
        /** @var array<string, true> $seen */
        $seen = [];

        foreach ($roots as $root) {
            $output = $this->runDir($root);
            $output->filter($outputRegexes);
            $output->value = $this->applyNameFilters($output->value);

            foreach (DirParser::parse($output, $root) as $entry) {
                $key = \strtolower($entry->path);

                if (isset($seen[$key])) {
                    continue;
                }

                if (!$acceptEntry($entry)) {
                    continue;
                }

                $seen[$key] = true;
                $entries[] = $entry;
            }
        }

        if (null !== $this->sort) {
            \usort($entries, $this->sort);
        }

        if ($this->reverseSorting) {
            $entries = \array_reverse($entries);
        }

        return $entries;
    }

    /**
     * @return string[]
     */
    private function buildOutputRegexes(): array
    {
        /** @var string[] $regexes */
        $regexes = [];

        if (true === $this->filesOnly) {
            $regexes[] = '/^' . self::ENTRY_LINE_PREFIX . '<DIR>\s+.*$/mi';
        } elseif (false === $this->filesOnly) {
            $regexes[] = '/^' . self::ENTRY_LINE_PREFIX . '\d+\s+.*$/mi';
        }

        if ($this->ignoreDotFiles) {
            $regexes[] = '/^' . self::ENTRY_LINE_PREFIX . '(?:<DIR>|\d+)\s+\.[^\r\n]*$/mi';
        }

        return $regexes;
    }

    private function applyNameFilters(string $output): string
    {
        if ([] === $this->nameFilters) {
            return $output;
        }

        /** @var array<int,array{regexes:string[],negate:bool}> $filters */
        $filters = $this->nameFilters;

        /** @var \Closure(string,string): bool $isMatch */
        $isMatch = Str::__asClosure('isMatch');

        $output = (string) \preg_replace_callback(
            '/^(' . self::ENTRY_LINE_PREFIX . '(?:<DIR>|\d+)\s+)(.+)$/mi',
            static function (array $m) use ($filters, $isMatch): string {
                $name = LarStr::trim($m[2]);

                if ('' === $name || '.' === $name || '..' === $name) {
                    return '';
                }

                /** @var array{regexes:string[],negate:bool} $filter */
                foreach ($filters as $filter) {
                    $matched = false;

                    /** @var string $regex */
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
            $output
        );

        $output = (string) \preg_replace('/^[ \t]*\R/m', '', $output);

        return LarStr::trim($output);
    }

    private function acceptEntry(Entry $entry): bool
    {
        /** @var \Closure(Entry): bool $filter */
        foreach ($this->entryFilters as $filter) {
            if (!$filter($entry)) {
                return false;
            }
        }

        return true;
    }

    private function runDir(string $root): Output
    {
        if ('Windows' !== PHP_OS_FAMILY) {
            throw Obj::sprintfInvalidArgumentException('WinDirFinder supports Windows only.');
        }

        $flags = '/s /-c /a /t:w';
        $command = \sprintf('dir "%s" %s', $root, $flags);

        $process = Process::fromShellCommandline($command);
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
                    $root,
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
        /** @var string[] $regexes */
        $regexes = [];

        foreach ((array) $patterns as $pattern) {
            if (!\is_string($pattern) || '' === $pattern) {
                throw Obj::sprintfInvalidArgumentException('Name pattern must be a non-empty string.');
            }

            if ($regexOnly) {
                $this->assertRegex($pattern);
                $regexes[] = $pattern;
            } else {
                $regexes[] = $this->toRegex($pattern);
            }
        }

        if ([] === $regexes) {
            throw Obj::sprintfInvalidArgumentException('At least one name pattern is required.');
        }

        return ['regexes' => $regexes, 'negate' => $negate];
    }

    /**
     * @param string|string[] $patterns
     * @return \Closure(Entry): bool
     */
    private function makePathFilter(string|array $patterns, bool $negate, bool $regexOnly = false): \Closure
    {
        return $this->makeEntryMatchFilter($patterns, $negate, $regexOnly, 'path', 'Path');
    }

    /**
     * @param string|string[] $patterns
     * @param 'name'|'path' $field
     * @return \Closure(Entry): bool
     */
    private function makeEntryMatchFilter(string|array $patterns, bool $negate, bool $regexOnly, string $field, string $label): \Closure
    {
        /** @var string[] $regexes */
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

        /** @var \Closure(string,string): bool $isMatch */
        $isMatch = Str::__asClosure('isMatch');

        return static function (Entry $entry) use ($regexes, $negate, $field, $isMatch): bool {
            $value = 'name' === $field ? $entry->name : $entry->path;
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
     * @return \Closure(Entry): bool
     */
    private function makeSizeFilter(string|int $size): \Closure
    {
        if (\is_int($size)) {
            return static fn(Entry $entry): bool => $entry->size === $size;
        }

        $expression = LarStr::trim($size);

        if (\str_contains($expression, '..')) {
            [$from, $to] = \explode('..', $expression, 2);
            $from = LarStr::trim($from);
            $to = LarStr::trim($to);

            $min = '' === $from ? null : self::parseSizeValue($from);
            $max = '' === $to ? null : self::parseSizeValue($to);

            return static function (Entry $entry) use ($min, $max): bool {
                if (null === $entry->size) {
                    return false;
                }

                if (null !== $min && $entry->size < $min) {
                    return false;
                }

                if (null !== $max && $entry->size > $max) {
                    return false;
                }

                return true;
            };
        }

        if (1 !== \preg_match('/^(>=|<=|>|<|==|=|!=)?\s*(.+)$/', $expression, $m)) {
            throw Obj::sprintfInvalidArgumentException('Invalid size expression: %s', [$size]);
        }

        $operator = '' === $m[1] ? '=' : $m[1];
        $value = self::parseSizeValue($m[2]);

        return static function (Entry $entry) use ($operator, $value): bool {
            if (null === $entry->size) {
                return false;
            }

            return match ($operator) {
                '>' => $entry->size > $value,
                '>=' => $entry->size >= $value,
                '<' => $entry->size < $value,
                '<=' => $entry->size <= $value,
                '!=' => $entry->size !== $value,
                default => $entry->size === $value,
            };
        };
    }

    private static function parseSizeValue(string $value): int
    {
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

    private static function toDateTime(\DateTimeInterface|string $date): \DateTimeImmutable
    {
        if ($date instanceof \DateTimeImmutable) {
            return $date;
        }

        if ($date instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($date);
        }

        return \DIClass(\DateTimeImmutable::class, [$date]);
    }

    private function toRegex(string $pattern): string
    {
        if (self::looksLikeRegex($pattern)) {
            $this->assertRegex($pattern);

            return $pattern;
        }

        return self::globToRegex($pattern);
    }

    private function assertRegex(string $regex): void
    {
        if (!Check::patternRegex($regex)) {
            throw Obj::sprintfInvalidArgumentException('Invalid regular expression: %s', [$regex]);
        }
    }

    private static function looksLikeRegex(string $pattern): bool
    {
        if ('' === $pattern) {
            return false;
        }

        $delimiter = $pattern[0];

        if (\ctype_alnum($delimiter) || '\\' === $delimiter) {
            return false;
        }

        $last = \strrpos($pattern, $delimiter);

        return false !== $last && $last > 0;
    }

    private static function globToRegex(string $glob): string
    {
        $regex = \preg_quote($glob, '#');
        $regex = \str_replace(['\*', '\?'], ['.*', '.'], $regex);

        return '#^' . $regex . '$#';
    }
}