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
    /**
     * @var string[]
     */
    private array $roots = [];

    private ?bool $filesOnly = null;

    private bool $ignoreDotFiles = true;

    /**
     * @var array<int, callable(array{path:string,name:string,isDir:bool,size:?int,modifiedAt:?\DateTimeImmutable}): bool>
     */
    private array $preFilters = [];

    /**
     * @var array<int, callable(array{path:string,name:string,isDir:bool,size:?int,modifiedAt:?\DateTimeImmutable}): bool>
     */
    private array $postFilters = [];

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
        $this->preFilters[] = $this->makeNameFilter($patterns, false);

        return $this;
    }

    /**
     * @param string|string[] $patterns
     */
    function notName(string|array $patterns): self
    {
        $this->preFilters[] = $this->makeNameFilter($patterns, true);

        return $this;
    }

    /**
     * @param string|string[] $regexps
     */
    function nameRegex(string|array $regexps): self
    {
        $this->preFilters[] = $this->makeNameFilter($regexps, false, true);

        return $this;
    }

    /**
     * @param string|string[] $regexps
     */
    function notNameRegex(string|array $regexps): self
    {
        $this->preFilters[] = $this->makeNameFilter($regexps, true, true);

        return $this;
    }

    /**
     * @param string|string[] $patterns
     */
    function path(string|array $patterns): self
    {
        $this->preFilters[] = $this->makePathFilter($patterns, false);

        return $this;
    }

    /**
     * @param string|string[] $patterns
     */
    function notPath(string|array $patterns): self
    {
        $this->preFilters[] = $this->makePathFilter($patterns, true);

        return $this;
    }

    /**
     * @param string|string[] $regexps
     */
    function pathRegex(string|array $regexps): self
    {
        $this->preFilters[] = $this->makePathFilter($regexps, false, true);

        return $this;
    }

    /**
     * @param string|string[] $regexps
     */
    function notPathRegex(string|array $regexps): self
    {
        $this->preFilters[] = $this->makePathFilter($regexps, true, true);

        return $this;
    }

    function size(string|int $size): self
    {
        $this->preFilters[] = $this->makeSizeFilter($size);

        return $this;
    }

    function modifiedAfter(\DateTimeInterface|string $date): self
    {
        $dateTime = self::toDateTime($date);

        $this->postFilters[] = static fn(array $ctx): bool => null !== $ctx['modifiedAt']
            && $ctx['modifiedAt'] > $dateTime;

        return $this;
    }

    function modifiedBefore(\DateTimeInterface|string $date): self
    {
        $dateTime = self::toDateTime($date);

        $this->postFilters[] = static fn(array $ctx): bool => null !== $ctx['modifiedAt']
            && $ctx['modifiedAt'] < $dateTime;

        return $this;
    }

    function modifiedBetween(\DateTimeInterface|string $from, \DateTimeInterface|string $to): self
    {
        $fromDateTime = self::toDateTime($from);
        $toDateTime = self::toDateTime($to);

        $this->postFilters[] = static fn(array $ctx): bool => null !== $ctx['modifiedAt']
            && $ctx['modifiedAt'] >= $fromDateTime
            && $ctx['modifiedAt'] <= $toDateTime;

        return $this;
    }

    /**
     * @param callable(Entry, Entry): int $callback
     */
    function sort(callable $callback): self
    {
        $this->sort = \Closure::fromCallable($callback);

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

        /** @var Entry[] $entries */
        $entries = [];
        /** @var array<string, true> $seen */
        $seen = [];

        $preAccept = $this->acceptPre(...);
        $postAccept = $this->acceptPost(...);

        foreach ($roots as $root) {
            $output = $this->runDir($root);

            foreach (DirParser::parse($output, $root, $preAccept, $postAccept) as $entry) {
                $key = \strtolower($entry->path);

                if (isset($seen[$key])) {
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
     * @param array{path:string,name:string,isDir:bool,size:?int,modifiedAt:?\DateTimeImmutable} $ctx
     */
    private function acceptPre(array $ctx): bool
    {
        if (true === $this->filesOnly && $ctx['isDir']) {
            return false;
        }

        if (false === $this->filesOnly && !$ctx['isDir']) {
            return false;
        }

        if ($this->ignoreDotFiles && '' !== $ctx['name'] && '.' === $ctx['name'][0]) {
            return false;
        }

        /** @var callable(array{path:string,name:string,isDir:bool,size:?int,modifiedAt:?\DateTimeImmutable}): bool $filter */
        foreach ($this->preFilters as $filter) {
            if (!$filter($ctx)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array{path:string,name:string,isDir:bool,size:?int,modifiedAt:?\DateTimeImmutable} $ctx
     */
    private function acceptPost(array $ctx): bool
    {
        /** @var callable(array{path:string,name:string,isDir:bool,size:?int,modifiedAt:?\DateTimeImmutable}): bool $filter */
        foreach ($this->postFilters as $filter) {
            if (!$filter($ctx)) {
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
     * @return callable(array{path:string,name:string,isDir:bool,size:?int,modifiedAt:?\DateTimeImmutable}): bool
     */
    private function makeNameFilter(string|array $patterns, bool $negate, bool $regexOnly = false): callable
    {
        return $this->makeMatchFilter($patterns, $negate, $regexOnly, 'name', 'Name');
    }

    /**
     * @param string|string[] $patterns
     * @return callable(array{path:string,name:string,isDir:bool,size:?int,modifiedAt:?\DateTimeImmutable}): bool
     */
    private function makePathFilter(string|array $patterns, bool $negate, bool $regexOnly = false): callable
    {
        return $this->makeMatchFilter($patterns, $negate, $regexOnly, 'path', 'Path');
    }

    /**
     * @param string|string[] $patterns
     * @param 'name'|'path' $field
     * @return callable(array{path:string,name:string,isDir:bool,size:?int,modifiedAt:?\DateTimeImmutable}): bool
     */
    private function makeMatchFilter(string|array $patterns, bool $negate, bool $regexOnly, string $field, string $label): callable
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

        /** @var callable(string,string): bool $isMatch */
        $isMatch = Str::__asClosure('isMatch');

        return static function (array $ctx) use ($regexes, $negate, $field, $isMatch): bool {
            $value = 'name' === $field ? $ctx['name'] : $ctx['path'];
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
     * @return callable(array{path:string,name:string,isDir:bool,size:?int,modifiedAt:?\DateTimeImmutable}): bool
     */
    private function makeSizeFilter(string|int $size): callable
    {
        if (\is_int($size)) {
            return static fn(array $ctx): bool => $ctx['size'] === $size;
        }

        $expression = LarStr::trim($size);

        if (\str_contains($expression, '..')) {
            [$from, $to] = \explode('..', $expression, 2);
            $from = LarStr::trim($from);
            $to = LarStr::trim($to);

            $min = '' === $from ? null : self::parseSizeValue($from);
            $max = '' === $to ? null : self::parseSizeValue($to);

            return static function (array $ctx) use ($min, $max): bool {
                $entrySize = $ctx['size'];

                if (null === $entrySize) {
                    return false;
                }

                if (null !== $min && $entrySize < $min) {
                    return false;
                }

                if (null !== $max && $entrySize > $max) {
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

        return static function (array $ctx) use ($operator, $value): bool {
            $entrySize = $ctx['size'];

            if (null === $entrySize) {
                return false;
            }

            return match ($operator) {
                '>' => $entrySize > $value,
                '>=' => $entrySize >= $value,
                '<' => $entrySize < $value,
                '<=' => $entrySize <= $value,
                '!=' => $entrySize !== $value,
                default => $entrySize === $value,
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