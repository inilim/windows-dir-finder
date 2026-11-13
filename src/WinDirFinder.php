<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use ArrayIterator;
use Closure;
use Countable;
use DateTimeImmutable;
use DateTimeInterface;
use Inilim\Tool\FS;
use Inilim\Tool\LarStr;
use Inilim\Tool\Str;
use InvalidArgumentException;
use IteratorAggregate;
use RuntimeException;
use Symfony\Component\Process\Process;
use Traversable;

/**
 * @implements IteratorAggregate<int,Entry>
 */
final class WinDirFinder implements IteratorAggregate, Countable
{
    /**
     * @var string[]
     */
    private array $roots = [];

    private ?bool $filesOnly = null;

    private bool $ignoreDotFiles = true;

    /**
     * @var array<int, callable(Entry): bool>
     */
    private array $filters = [];

    /**
     * @var null|\Closure(Entry, Entry): int
     */
    private ?Closure $sort = null;

    private bool $reverseSorting = false;

    /**
     * @param string|string[] $dirs
     */
    function in(string|array $dirs): self
    {
        foreach ((array) $dirs as $dir) {
            if (!\is_string($dir) || '' === $dir) {
                throw \DIClass(InvalidArgumentException::class, ['Directory path must be a non-empty string.']);
            }

            $path = \realpath($dir);

            if (false === $path) {
                if (!FS::isDir($dir)) {
                    throw \DIClass(InvalidArgumentException::class, [\sprintf('Directory does not exist: %s', $dir)]);
                }

                $path = $dir;
            }

            if (!FS::isDir($path)) {
                throw \DIClass(InvalidArgumentException::class, [\sprintf('Path is not a directory: %s', $path)]);
            }

            $this->roots[] = self::normalizePath($path);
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
        $this->filters[] = $this->makeNameFilter($patterns, false);

        return $this;
    }

    /**
     * @param string|string[] $patterns
     */
    function notName(string|array $patterns): self
    {
        $this->filters[] = $this->makeNameFilter($patterns, true);

        return $this;
    }

    /**
     * @param string|string[] $regexps
     */
    function nameRegex(string|array $regexps): self
    {
        $this->filters[] = $this->makeNameFilter($regexps, false, true);

        return $this;
    }

    /**
     * @param string|string[] $regexps
     */
    function notNameRegex(string|array $regexps): self
    {
        $this->filters[] = $this->makeNameFilter($regexps, true, true);

        return $this;
    }

    /**
     * @param string|string[] $patterns
     */
    function path(string|array $patterns): self
    {
        $this->filters[] = $this->makePathFilter($patterns, false);

        return $this;
    }

    /**
     * @param string|string[] $patterns
     */
    function notPath(string|array $patterns): self
    {
        $this->filters[] = $this->makePathFilter($patterns, true);

        return $this;
    }

    /**
     * @param string|string[] $regexps
     */
    function pathRegex(string|array $regexps): self
    {
        $this->filters[] = $this->makePathFilter($regexps, false, true);

        return $this;
    }

    /**
     * @param string|string[] $regexps
     */
    function notPathRegex(string|array $regexps): self
    {
        $this->filters[] = $this->makePathFilter($regexps, true, true);

        return $this;
    }

    function size(string|int $size): self
    {
        $this->filters[] = $this->makeSizeFilter($size);

        return $this;
    }

    function modifiedAfter(DateTimeInterface|string $date): self
    {
        $dateTime = self::toDateTime($date);

        $this->filters[] = static fn(Entry $entry): bool => null !== $entry->modifiedAt
            && $entry->modifiedAt > $dateTime;

        return $this;
    }

    function modifiedBefore(DateTimeInterface|string $date): self
    {
        $dateTime = self::toDateTime($date);

        $this->filters[] = static fn(Entry $entry): bool => null !== $entry->modifiedAt
            && $entry->modifiedAt < $dateTime;

        return $this;
    }

    function modifiedBetween(DateTimeInterface|string $from, DateTimeInterface|string $to): self
    {
        $fromDateTime = self::toDateTime($from);
        $toDateTime = self::toDateTime($to);

        $this->filters[] = static fn(Entry $entry): bool => null !== $entry->modifiedAt
            && $entry->modifiedAt >= $fromDateTime
            && $entry->modifiedAt <= $toDateTime;

        return $this;
    }

    /**
     * @param callable(Entry, Entry): int $callback
     */
    function sort(callable $callback): self
    {
        $this->sort = Closure::fromCallable($callback);

        return $this;
    }

    function sortByName(bool $natural = false): self
    {
        $this->sort = static function (Entry $a, Entry $b) use ($natural): int {
            return $natural
                ? strnatcasecmp($a->name, $b->name)
                : strcasecmp($a->name, $b->name);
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

    function getIterator(): Traversable
    {
        return \DIClass(ArrayIterator::class, [$this->resolve()]);
    }

    function count(): int
    {
        return count($this->resolve());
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
            $cwd = getcwd();

            if (false === $cwd) {
                throw \DIClass(RuntimeException::class, ['Unable to determine current directory.']);
            }

            $roots[] = self::normalizePath($cwd);
        }

        /** @var Entry[] $entries */
        $entries = [];
        /** @var array<string, true> $seen */
        $seen = [];

        foreach ($roots as $root) {
            $output = $this->runDir($root);

            foreach (DirParser::parse($output, $root) as $entry) {
                $key = strtolower($entry->path);

                if (isset($seen[$key])) {
                    continue;
                }

                if (!$this->accept($entry)) {
                    continue;
                }

                $seen[$key] = true;
                $entries[] = $entry;
            }
        }

        if (null !== $this->sort) {
            usort($entries, $this->sort);
        }

        if ($this->reverseSorting) {
            $entries = array_reverse($entries);
        }

        return $entries;
    }

    private function accept(Entry $entry): bool
    {
        if (true === $this->filesOnly && $entry->isDir) {
            return false;
        }

        if (false === $this->filesOnly && !$entry->isDir) {
            return false;
        }

        if ($this->ignoreDotFiles && '' !== $entry->name && '.' === $entry->name[0]) {
            return false;
        }

        foreach ($this->filters as $filter) {
            if (!$filter($entry)) {
                return false;
            }
        }

        return true;
    }

    private function runDir(string $root): string
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            throw \DIClass(RuntimeException::class, ['WinDirFinder supports Windows only.']);
        }

        $flags = '/s /-c /a /t:w';
        $command = sprintf('dir %s %s', escapeshellarg($root), $flags);

        $process = Process::fromShellCommandline($command);
        $process->setTimeout(null);
        $process->run();

        if (!$process->isSuccessful()) {
            $error = LarStr::trim($process->getErrorOutput());

            if ('' === $error) {
                $error = LarStr::trim($process->getOutput());
            }

            throw \DIClass(RuntimeException::class, [sprintf(
                'DIR command failed for "%s": %s',
                $root,
                '' === $error ? 'unknown error' : $error
            )]);
        }

        return $process->getOutput();
    }

    /**
     * @param string|string[] $patterns
     * @return callable(Entry): bool
     */
    private function makeNameFilter(string|array $patterns, bool $negate, bool $regexOnly = false): callable
    {
        /** @var string[] $regexes */
        $regexes = [];

        foreach ((array) $patterns as $pattern) {
            if (!\is_string($pattern) || '' === $pattern) {
                throw \DIClass(InvalidArgumentException::class, ['Name pattern must be a non-empty string.']);
            }

            if ($regexOnly) {
                $this->assertRegex($pattern);
                $regexes[] = $pattern;
            } else {
                $regexes[] = $this->toRegex($pattern);
            }
        }

        if ([] === $regexes) {
            throw \DIClass(InvalidArgumentException::class, ['At least one name pattern is required.']);
        }

        return static function (Entry $entry) use ($regexes, $negate): bool {
            $matched = false;

            foreach ($regexes as $regex) {
                if (Str::isMatch($regex, $entry->name)) {
                    $matched = true;
                    break;
                }
            }

            return $negate ? !$matched : $matched;
        };
    }

    /**
     * @param string|string[] $patterns
     * @return callable(Entry): bool
     */
    private function makePathFilter(string|array $patterns, bool $negate, bool $regexOnly = false): callable
    {
        /** @var string[] $regexes */
        $regexes = [];

        foreach ((array) $patterns as $pattern) {
            if (!\is_string($pattern) || '' === $pattern) {
                throw \DIClass(InvalidArgumentException::class, ['Path pattern must be a non-empty string.']);
            }

            if ($regexOnly) {
                $this->assertRegex($pattern);
                $regexes[] = $pattern;
            } else {
                $regexes[] = $this->toRegex($pattern);
            }
        }

        if ([] === $regexes) {
            throw \DIClass(InvalidArgumentException::class, ['At least one path pattern is required.']);
        }

        return static function (Entry $entry) use ($regexes, $negate): bool {
            $matched = false;

            foreach ($regexes as $regex) {
                if (Str::isMatch($regex, $entry->path)) {
                    $matched = true;
                    break;
                }
            }

            return $negate ? !$matched : $matched;
        };
    }

    /**
     * @return callable(Entry): bool
     */
    private function makeSizeFilter(string|int $size): callable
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

        if (\preg_match('/^(>=|<=|>|<|==|=|!=)?\s*(.+)$/', $expression, $m) !== 1) {
            throw \DIClass(InvalidArgumentException::class, [\sprintf('Invalid size expression: %s', $size)]);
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
        if (\preg_match('/^([0-9]+(?:\.[0-9]+)?)\s*([KMGT]?)(?:B)?$/i', LarStr::trim($value), $m) !== 1) {
            throw \DIClass(InvalidArgumentException::class, [\sprintf('Invalid size value: %s', $value)]);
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

    private static function toDateTime(DateTimeInterface|string $date): DateTimeImmutable
    {
        if ($date instanceof DateTimeImmutable) {
            return $date;
        }

        if ($date instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($date);
        }

        return \DIClass(DateTimeImmutable::class, [$date]);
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
        if (@\preg_match($regex, '') === false) {
            throw \DIClass(InvalidArgumentException::class, [sprintf('Invalid regular expression: %s', $regex)]);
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

    private static function normalizePath(string $path): string
    {
        $path = \strtr($path, ['/' => '\\']);
        $path = \preg_replace('/\\\\+/', '\\\\', $path) ?? $path;

        if (\preg_match('/^([A-Za-z]):\\\\?$/', $path, $m) === 1) {
            return $m[1] . ':\\';
        }

        $trimmed = \rtrim($path, '\\');

        return '' === $trimmed ? '\\' : $trimmed;
    }
}
