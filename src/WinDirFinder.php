<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\Arr;
use Inilim\Tool\Assert;
use Inilim\Tool\FS;
use Inilim\Tool\LarStr;
use Inilim\Tool\Obj;
use Inilim\Tool\Path;
use Inilim\WinDirFinder\EntryParser;
use Inilim\WinDirFinder\Filter;
use Inilim\WinDirFinder\Mode;
use Inilim\WinDirFinder\PrepareOutput;
use Inilim\WinDirFinder\SplFileInfo;
use Symfony\Component\Process\Process;

/**
 * Поиск файлов и директорий на Windows с использованием команды `dir`.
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
    /**
     * @var string[]
     */
    private static array $defaultVcsPatterns = ['.svn', '_svn', 'CVS', '_darcs', '.arch-params', '.monotone', '.bzr', '.git', '.hg'];
    /**
     * @var string[]
     */
    private static array $customVcsPatterns = [];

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
        foreach ((array) $pattern as $p) {
            self::$customVcsPatterns[] = $p;
        }

        self::$customVcsPatterns = Arr::unique(self::$customVcsPatterns);
    }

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

            $ptd = Path::normalize($path);

            if (\in_array($ptd, $this->dirs, true)) {
                throw Obj::sprintfInvalidArgumentException('Dublicate dir "%s"', [$dir]);
            }

            $this->dirs[] = $ptd;
        }

        return $this;
    }

    /**
     * Ограничивает поиск только файлами.
     */
    function files(): self
    {
        $this->mode &= ~(Mode::FILES_AND_DIRS | Mode::ONLY_DIRS);
        $this->mode |= Mode::ONLY_FILES;
        return $this;
    }

    /**
     * Ограничивает поиск только директориями.
     */
    function directories(): self
    {
        $this->mode &= ~(Mode::FILES_AND_DIRS | Mode::ONLY_FILES);
        $this->mode |= Mode::ONLY_DIRS;
        return $this;
    }

    /**
     * Включает или отключает игнорирование скрытых файлов (начинающихся с точки).
     */
    function ignoreDotFiles(bool $ignore): self
    {
        if ($ignore) {
            $this->mode |= Mode::IGNORE_DOT_FILES;
        } else {
            $this->mode &= ~Mode::IGNORE_DOT_FILES;
        }
        return $this;
    }

    /**
     */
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
     * @param string|string[] $names
     */
    function name(string|array $names): self
    {
        foreach ((array)$names as $name) {
            $this->filter->names[] = \preg_quote($name, Filter::DELIMITER);
        }
        return $this;
    }

    /**
     * @param string|string[] $regexes
     */
    function nameRegex(string|array $regexes): self
    {
        foreach ((array)$regexes as $regex) {
            Assert::patternRegex($regex);
            $this->filter->nameRegexes[] = $regex;
        }
        return $this;
    }

    /**
     * @param string|string[] $names
     */
    function notName(string|array $names): self
    {
        foreach ((array)$names as $name) {
            $this->filter->notNames[] = \preg_quote($name, Filter::DELIMITER);
        }
        return $this;
    }

    /**
     * @param string|string[] $regexes
     */
    function notNameRegex(string|array $regexes): self
    {
        foreach ((array)$regexes as $regex) {
            Assert::patternRegex($regex);
            $this->filter->notNameRegexes[] = $regex;
        }
        return $this;
    }

    /**
     * @param string|string[] $paths
     */
    function path(string|array $paths): self
    {
        foreach ((array)$paths as $path) {
            $this->filter->paths[] = \preg_quote($path, Filter::DELIMITER);
        }
        return $this;
    }

    /**
     * @param string|string[] $regexes
     */
    function pathRegex(string|array $regexes): self
    {
        foreach ((array)$regexes as $regex) {
            Assert::patternRegex($regex);
            $this->filter->pathRegexes[] = $regex;
        }
        return $this;
    }

    /**
     * @param string|string[] $paths
     */
    function notPath(string|array $paths): self
    {
        foreach ((array)$paths as $path) {
            $this->filter->notPaths[] = \preg_quote($path, Filter::DELIMITER);
        }
        return $this;
    }

    /**
     * @param string|string[] $regexes
     */
    function notPathRegex(string|array $regexes): self
    {
        foreach ((array)$regexes as $regex) {
            Assert::patternRegex($regex);
            $this->filter->notPathRegexes[] = $regex;
        }
        return $this;
    }

    /**
     * Сортирует результаты с помощью пользовательской функции.
     *
     * @param \Closure(SplFileInfo, SplFileInfo):int $callback
     */
    function sort(\Closure $callback): self
    {
        $this->sort = $callback;
        $this->mode |= Mode::SORT;
        return $this;
    }

    /**
     * Сортирует результаты по имени.
     */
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

    /**
     * Сортирует результаты по размеру.
     */
    function sortBySize(): self
    {
        $this->sort = static function (SplFileInfo $a, SplFileInfo $b): int {
            return ($a->output_size ?? $a->getSize()) <=> ($b->output_size ?? $b->getSize());
        };
        $this->mode |= Mode::SORT;
        return $this;
    }

    /**
     * Сортирует результаты по времени изменения.
     */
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
            return \DIClass(\ArrayIterator::class, [$this->resolve()]);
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
     * @return \Generator<int,Output>
     */
    function yieldOutputs(): \Generator
    {
        if ('Windows' !== PHP_OS_FAMILY) {
            throw Obj::sprintfInvalidArgumentException('%s supports Windows only.', [self::class]);
        }
        if ([] === $this->dirs) {
            throw Obj::sprintfLogicException('No directories to search. Call in() first.');
        }

        foreach ($this->dirs as $pathToDir) {
            yield $this->runDir($pathToDir);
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
        $parser = \DIClass(EntryParser::class);
        $defaultVcs = $this->mode & Mode::IGNORE_VCS_FILES
            ? self::$defaultVcsPatterns
            : [];
        $customVcs = $this->mode & Mode::IGNORE_VCS_FILES
            ? self::$customVcsPatterns
            : [];
        $filter = $this->filter;
        $prepare = \DIClass(PrepareOutput::class);

        foreach ($this->yieldOutputs() as $output) {

            $prepare->first($output);
            $prepare->createTags($output);

            foreach ($parser->parse($output, true, $defaultVcs, $customVcs, $filter) as $spl) {
                yield $spl;
            }
        }
    }

    private function runDir(string $pathToDir): Output
    {
        $a_flag = match (true) {
            (bool)($this->mode & Mode::ONLY_DIRS) => '/ad',
            (bool)($this->mode & Mode::ONLY_FILES) => '/a-d',
            (bool)($this->mode & Mode::FILES_AND_DIRS) => '/a', // показать все файлы, включая скрытые и системные.
        };

        $flags = [
            '/s', // рекурсивно
            // '/b', // упрощенный формат списка
            '/-c', // убирает пробельный разделитель в числах "17 595" > "17595"
            $a_flag,
            '/t:w', // Дата последней записи
        ];
        $flags = \implode(' ', $flags);
        $command = \sprintf('dir "%s" %s', $pathToDir, $flags);
        // fromShellCommandline не обрабатывает команду, нас это устраивает
        $process = \DIClass(Process::class, [[]])::fromShellCommandline($command);
        // утилита dir может отдавать техническую информацию на разных языках, в зависимости от локали окружения.
        // Мы ставим env чтобы гарантировать вывод в латинице
        $process->setEnv([
            'LANG'    => 'en_US.UTF-8',
            'LC_ALL'  => 'en_US.UTF-8',
            'LC_CTYPE' => 'en_US.UTF-8',
        ]);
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

        return \DIClass(Output::class, [
            $process->getOutput(),
            $this->mode,
            $pathToDir,
        ]);
    }
}