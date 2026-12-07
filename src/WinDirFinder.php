<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\Arr;
use Inilim\Tool\Closure\Assert as ClosureAssert;
use Inilim\Tool\Closure\FS as ClosureFS;
use Inilim\Tool\Closure\Path as ClosurePath;
use Inilim\Tool\ID;
use Inilim\Tool\LarStr;
use Inilim\Tool\Obj;
use Inilim\WinDirFinder\EntryParser;
use Inilim\WinDirFinder\Filter;
use Inilim\WinDirFinder\Mode;
use Inilim\WinDirFinder\PrepareOutput;
use Inilim\WinDirFinder\SplFileInfo;
use Symfony\Component\Process\Process;

/**
 * @api
 * 
 *
 * @implements \IteratorAggregate<int,SplFileInfo>
 */
final class WinDirFinder implements \IteratorAggregate, \Countable
{
    /**
     * @var string[]
     */
    private array $dirs = [];
    /**
     * @var integer \Inilim\WinDirFinder\Mode
     */
    private int $mode = 0;
    /**
     * @var null|\Closure(SplFileInfo,SplFileInfo):int
     */
    private ?\Closure $sort = null;
    private Filter $filter;

    function __construct()
    {
        $this->filter = \DIClass(Filter::class);
        $this->mode |= Mode::FILES_AND_DIRS | Mode::IGNORE_DOT_FILES | Mode::IGNORE_VCS_FILES;
    }

    /**
     * Adds VCS patterns.
     *
     * @see ignoreVCS()
     *
     * @param string|string[] $pattern VCS patterns to ignore
     */
    static function addVCSPattern(string|array $pattern): void
    {
        $vcs = &Filter::$customVcsPatterns;
        foreach ((array) $pattern as $p) {
            $vcs[] = $p;
        }

        $vcs = Arr::unique($vcs);
    }

    /**
     * @param string|string[] $dirs
     */
    function in(string|array $dirs): self
    {
        $normPath = ClosurePath::normalize();
        $realPath = ClosurePath::realPath();
        $isDir = ClosureFS::isDir();
        $d = &$this->dirs;

        foreach ((array) $dirs as $dir) {
            if (!\is_string($dir) || '' === $dir) {
                throw new \InvalidArgumentException('Directory path must be a non-empty string.');
            }

            $path = $realPath($dir);

            if (null === $path || !$isDir($path)) {
                throw Obj::sprintfInvalidArgumentException('Directory does not exist: %s', [$dir]);
            }

            $ptd = $normPath($path);

            if (\in_array($ptd, $d, true)) {
                throw Obj::sprintfInvalidArgumentException('Dublicate dir "%s"', [$dir]);
            }

            $d[] = $ptd;
        }

        return $this;
    }

    function files(): self
    {
        $this->mode &= ~(Mode::FILES_AND_DIRS | Mode::ONLY_DIRS);
        $this->mode |= Mode::ONLY_FILES;
        return $this;
    }

    function directories(): self
    {
        $this->mode &= ~(Mode::FILES_AND_DIRS | Mode::ONLY_FILES);
        $this->mode |= Mode::ONLY_DIRS;
        return $this;
    }

    function ignoreDotFiles(bool $ignore): self
    {
        if ($ignore) {
            $this->mode |= Mode::IGNORE_DOT_FILES;
        } else {
            $this->mode &= ~Mode::IGNORE_DOT_FILES;
        }
        return $this;
    }

    function ignoreVCS(bool $ignoreVCS): self
    {
        if ($ignoreVCS) {
            $this->mode |= Mode::IGNORE_VCS_FILES;
        } else {
            $this->mode &= ~Mode::IGNORE_VCS_FILES;
        }

        return $this;
    }

    /**
     * @deprecated Use nameContains() instead.
     * @param string|string[] $names
     */
    function name(string|array $names): self
    {
        return $this->nameContains($names);
    }

    /**
     * @param string|string[] $names
     */
    function nameContains(string|array $names): self
    {
        $n = &$this->filter->names;
        foreach ((array)$names as $name) {
            $n[] = $name;
        }
        return $this;
    }

    /**
     * @param string|string[] $regexes
     */
    function nameRegex(string|array $regexes): self
    {
        $patternRegex = ClosureAssert::patternRegex();
        $n = &$this->filter->nameRegexes;
        foreach ((array)$regexes as $regex) {
            $patternRegex($regex);
            $n[] = $regex;
        }
        return $this;
    }

    /**
     * Match by name using glob pattern.
     *
     * TODO Наши тесты проверяют все wildcards?
     * Supported wildcards:
     * - `*` matches any sequence of characters
     * - `?` matches any single character
     * - `[abc]` matches any character in the set
     * - `[!abc]` matches any character NOT in the set
     *
     * @param string|string[] $globs
     */
    function nameGlob(string|array $globs): self
    {
        $g = &$this->filter->nameGlobs;
        foreach ((array) $globs as $glob) {
            $g[] = $glob;
        }
        return $this;
    }

    /**
     * @deprecated Use notNameContains() instead.
     * @param string|string[] $names
     */
    function notName(string|array $names): self
    {
        return $this->notNameContains($names);
    }

    /**
     * @param string|string[] $names
     */
    function notNameContains(string|array $names): self
    {
        $n = &$this->filter->notNames;
        foreach ((array)$names as $name) {
            $n[] = $name;
        }
        return $this;
    }

    /**
     * @param string|string[] $regexes
     */
    function notNameRegex(string|array $regexes): self
    {
        $patternRegex = ClosureAssert::patternRegex();
        $n = &$this->filter->notNameRegexes;
        foreach ((array)$regexes as $regex) {
            $patternRegex($regex);
            $n[] = $regex;
        }
        return $this;
    }

    /**
     * @param string|string[] $globs
     */
    function notNameGlob(string|array $globs): self
    {
        $n = &$this->filter->notNameGlobs;
        foreach ((array) $globs as $glob) {
            $n[] = $glob;
        }
        return $this;
    }

    /**
     * @deprecated Use pathContains() instead.
     * @param string|string[] $paths
     */
    function path(string|array $paths): self
    {
        return $this->pathContains($paths);
    }

    /**
     * @param string|string[] $paths
     */
    function pathContains(string|array $paths): self
    {
        $p = &$this->filter->paths;
        foreach ((array)$paths as $path) {
            $p[] = \strtr($path, ['\\' => '/']);
        }
        return $this;
    }

    /**
     * @param string|string[] $regexes
     */
    function pathRegex(string|array $regexes): self
    {
        $patternRegex = ClosureAssert::patternRegex();
        $p = &$this->filter->pathRegexes;
        foreach ((array)$regexes as $regex) {
            $patternRegex($regex);
            $p[] = $regex;
        }
        return $this;
    }

    /**
     * @param string|string[] $globs
     */
    function pathGlob(string|array $globs): self
    {
        $p = &$this->filter->pathGlobs;
        foreach ((array) $globs as $glob) {
            $p[] = $glob;
        }
        return $this;
    }

    /**
     * @deprecated Use notPathContains() instead.
     * @param string|string[] $paths
     */
    function notPath(string|array $paths): self
    {
        return $this->notPathContains($paths);
    }

    /**
     * @param string|string[] $paths
     */
    function notPathContains(string|array $paths): self
    {
        $p = &$this->filter->notPaths;
        foreach ((array)$paths as $path) {
            $p[] = \strtr($path, ['\\' => '/']);
        }
        return $this;
    }

    /**
     * @param string|string[] $regexes
     */
    function notPathRegex(string|array $regexes): self
    {
        $patternRegex = ClosureAssert::patternRegex();
        $p = &$this->filter->notPathRegexes;
        foreach ((array)$regexes as $regex) {
            $patternRegex($regex);
            $p[] = $regex;
        }
        return $this;
    }

    /**
     * @param string|string[] $globs
     */
    function notPathGlob(string|array $globs): self
    {
        $p = &$this->filter->notPathGlobs;
        foreach ((array) $globs as $glob) {
            $p[] = $glob;
        }
        return $this;
    }

    /**
     * @param int|int[] $depths
     */
    function depth(int|array $depths): self
    {
        $d = &$this->filter->depths;
        $natural = ClosureAssert::natural();
        foreach ((array) $depths as $depth) {
            $natural($depth, 'Depth must be a non-negative integer.');
            $d[] = $depth;
        }
        $d = \array_values(Arr::unique($d));
        return $this;
    }

    /**
     * @param \Closure(SplFileInfo, SplFileInfo):int $callback
     */
    function sort(\Closure $callback): self
    {
        $this->sort = $callback;
        $this->mode |= Mode::SORT;
        return $this;
    }

    function sortByName(bool $useNaturalSort = false): self
    {
        $this->sort = static function (SplFileInfo $a, SplFileInfo $b) use ($useNaturalSort): int {
            return $useNaturalSort
                ? \strnatcasecmp($a->output_filename, $b->output_filename)
                : \strcasecmp($a->output_filename, $b->output_filename);
        };
        $this->mode |= Mode::SORT;
        return $this;
    }

    function sortBySize(): self
    {
        $this->sort = static function (SplFileInfo $a, SplFileInfo $b): int {
            return ($a->output_size ?? $a->getSize()) <=> ($b->output_size ?? $b->getSize());
        };
        $this->mode |= Mode::SORT;
        return $this;
    }

    function sortByModifiedTime(): self
    {
        $this->sort = static function (SplFileInfo $a, SplFileInfo $b): int {
            return ($a->output_modified_at->getTimestamp()) <=> ($b->output_modified_at->getTimestamp());
        };
        $this->mode |= Mode::SORT;
        return $this;
    }

    function reverseSorting(): self
    {
        $this->mode |= Mode::REVERSE_SORTING;
        return $this;
    }

    /**
     * @return \Traversable<int,SplFileInfo>
     */
    function getIterator(): \Traversable
    {
        if (($this->mode & Mode::SORT) || ($this->mode & Mode::REVERSE_SORTING)) {
            return new \ArrayIterator($this->resolve());
        }

        return $this->yieldEntries();
    }

    function count(): int
    {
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
     * Checks if the finder yields at least one entry.
     */
    function hasResults(): bool
    {
        foreach ($this->yieldEntries() as $entry) {
            return true;
        }

        return false;
    }

    /**
     * @return \Generator<int,Output>
     */
    function yieldOutputs(): \Generator
    {
        if ('Windows' !== \PHP_OS_FAMILY) {
            throw Obj::sprintfInvalidArgumentException('%s supports Windows only.', [self::class]);
        }
        if ([] === $this->dirs) {
            throw new \LogicException('No directories to search. Call in() first.');
        }

        $separator = '__' . ID::uuidv4() . '__';
        $command = $this->buildCommand($separator);
        // VD::de($command);

        // fromShellCommandline не обрабатывает команду, нас это устраивает
        $process = \DIClass(Process::class, [[]])::fromShellCommandline($command);
        unset($command);
        $process->setTimeout(null);
        $process->run();

        if (!$process->isSuccessful()) {
            $error = LarStr::trim($process->getErrorOutput());

            if ('' === $error) {
                $error = LarStr::trim($process->getOutput());
            }

            throw Obj::sprintfRuntimeException(
                'DIR command failed: %s',
                ['' === $error ? 'unknown error' : $error]
            );
        }

        $parts = $process->getOutput();
        unset($process);
        $parts = \explode($separator, $parts);
        unset($separator);

        foreach ($this->dirs as $idx => $pathToDir) {
            yield new Output($parts[$idx], $this->mode, $pathToDir);
            unset($parts[$idx]);
        }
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

        if ($this->mode & Mode::REVERSE_SORTING) {
            $entries = \array_reverse($entries);
        }

        return $entries;
    }

    /**
     * @return \Generator<int,SplFileInfo>
     */
    private function yieldEntries(): \Generator
    {
        $defaultVcs = $this->mode & Mode::IGNORE_VCS_FILES
            ? Filter::$defaultVcsPatterns
            : [];
        $customVcs = $this->mode & Mode::IGNORE_VCS_FILES
            ? Filter::$customVcsPatterns
            : [];
        $filter = $this->filter;
        $parser = \DIClass(EntryParser::class);
        $prepare = \DIClass(PrepareOutput::class);

        foreach ($this->yieldOutputs() as $output) {

            $prepare->first($output);
            $prepare->createTags($output);

            foreach ($parser->parse($output, true, $defaultVcs, $customVcs, $filter) as $spl) {
                yield $spl;
            }
        }
    }

    private function buildCommand(string $separator): string
    {
        $a_flag = match (true) {
            (bool)($this->mode & Mode::ONLY_DIRS) => '/ad',
            (bool)($this->mode & Mode::ONLY_FILES) => '/a-d',
            (bool)($this->mode & Mode::FILES_AND_DIRS) => '/a',
        };

        $flags = \implode(' ', [
            '/s',   // рекурсивно
            '/-c',  // убирает пробельный разделитель в числах "17 595" > "17595"
            $a_flag,
            '/t:w', // Дата последней записи
        ]);

        $commands = [];
        foreach ($this->dirs as $pathToDir) {
            $commands[] = \sprintf('dir "%s" %s', $pathToDir, $flags);
        }

        return \implode(' & ' . \sprintf('echo %s', $separator) . ' & ', $commands);
    }
}
