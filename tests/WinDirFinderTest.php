<?php

declare(strict_types=1);

namespace Inilim\Test;

use Inilim\WinDirFinder\Output;
use Inilim\WinDirFinder\WinDirFinder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

final class WinDirFinderTest extends TestCase
{
    private string $fixtureDir;
    private string $flatFixtureDir;
    private string $sizeFixtureDir;
    private string $vcsFixtureDir;
    private ?string $spaceFixtureDir = null;

    protected function setUp(): void
    {
        if ('Windows' !== \PHP_OS_FAMILY) {
            $this->markTestSkipped('WinDirFinder requires Windows.');
        }

        $this->fixtureDir     = __DIR__ . '/fixtures';
        $this->flatFixtureDir = __DIR__ . '/flat_fixtures';
        $this->sizeFixtureDir = __DIR__ . '/size_fixtures';
        $this->vcsFixtureDir  = __DIR__ . '/vcs_fixtures';
    }

    protected function tearDown(): void
    {
        if (null !== $this->spaceFixtureDir) {
            $this->removeDir($this->spaceFixtureDir);
            $this->spaceFixtureDir = null;
        }
    }

    private function removeDir(string $dir): void
    {
        if (!\is_dir($dir)) {
            return;
        }

        new Filesystem()->remove($dir);
    }

    /**
     * Создает фикстуры для проверки поведения ignoreDotFiles в отношении
     * имён, начинающихся с пробела, с пробела+точки и просто с точки.
     *
     * ВАЖНО:
     *  - " foo"   - валидное имя, НЕ должно фильтроваться ignoreDotFiles;
     *  - " .foo"  - пробел + точка - скрытое, должно фильтроваться;
     *  - ".foo"   - просто точка - скрытое, должно фильтроваться.
     *
     * Ведущий пробел в именах нельзя сохранить в git, поэтому создаём на лету.
     */
    private function createSpaceFixtures(): string
    {
        $dir = __DIR__ . '/space_fixtures';

        if (\is_dir($dir)) {
            $this->removeDir($dir);
        }

        \mkdir($dir, 0777, true);

        // обычная папка и обычный файл
        \mkdir($dir . '/regular', 0777, true);
        \file_put_contents($dir . '/regular/file.txt', 'regular');
        \file_put_contents($dir . '/regular_file.txt', 'regular file');

        // валидные имена с ведущим пробелом (пробел сам по себе — не скрытый)
        \mkdir($dir . '/ leading_space_dir', 0777, true);
        \file_put_contents($dir . '/ leading_space_dir/inner.txt', 'space dir');
        \file_put_contents($dir . '/ leading_space_file.txt', 'space file');

        // скрытые: пробел + точка
        \mkdir($dir . '/ .space_dot_dir', 0777, true);
        \file_put_contents($dir . '/ .space_dot_dir/inner.txt', 'space dot dir');
        \file_put_contents($dir . '/ .space_dot_file.txt', 'space dot file');

        // скрытые: просто точка
        \mkdir($dir . '/.dot_dir', 0777, true);
        \file_put_contents($dir . '/.dot_dir/inner.txt', 'dot dir');
        \file_put_contents($dir . '/.dot_file.txt', 'dot file');

        $this->spaceFixtureDir = $dir;

        \register_shutdown_function(static function () use ($dir) {
            new Filesystem()->remove($dir);
        });

        return $dir;
    }

    /**
     * @param iterable<\SplFileInfo> $finder
     * @return string[]
     */
    private function collectRelativePaths(iterable $finder, string $baseDir, bool $sort): array
    {
        $paths = [];
        $realBase = \realpath($baseDir);
        if (false === $realBase) {
            $realBase = $baseDir;
        }
        $baseDir = \str_replace('\\', '/', \strtolower($realBase));

        foreach ($finder as $file) {
            $realPath = $file->getRealPath();
            if (false === $realPath) {
                $realPath = $file->getPathname();
            }
            $path = \str_replace('\\', '/', \strtolower($realPath));

            if (\str_starts_with($path, $baseDir . '/')) {
                $rel = \substr($path, \strlen($baseDir) + 1);
            } else {
                $rel = $file->getFilename();
            }
            $paths[] = $rel;
        }

        if ($sort) {
            \sort($paths);
        }

        return $paths;
    }

    function testFiles(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testDirectories(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->directories()->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->directories()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testDefaultIgnoreDotFilesAndVCS(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testIgnoreDotFiles(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testIgnoreVCS(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->ignoreDotFiles(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->ignoreDotFiles(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testNameLiteral(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->name('file1.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->name('file1.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testNameArray(): void
    {
        $names = ['file1.txt', 'deep.txt'];

        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->name($names)->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->name($names)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testNameRegex(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->name('/\.txt$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->nameRegex('/\.txt$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testNotNameLiteral(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->notName('file2.log')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->notName('file2.log')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testNotNameRegex(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->notName('/\.log$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->notNameRegex('/\.log$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testPathLiteral(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->path('dir1')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->path('dir1')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testPathArray(): void
    {
        $paths = ['dir1', 'dir2'];

        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->path($paths)->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->path($paths)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testPathRegex(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->path('#sub1#')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->pathRegex('#sub1#')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testNotPathLiteral(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->notPath('dir2')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->notPath('dir2')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testNotPathRegex(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->notPath('#dir2#')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->notPathRegex('#dir2#')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    /**
     * name() и nameRegex() образуют единую группу включения (OR).
     * Файл попадает в результат, если совпал хотя бы один паттерн из обеих коллекций.
     */
    function testNameAndNameRegexCombined(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder
            ->in($this->fixtureDir)
            ->files()
            ->name('file1.txt')
            ->name('/\.log$/')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder
            ->in($this->fixtureDir)
            ->files()
            ->name('file1.txt')
            ->nameRegex('/\.log$/')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    /**
     * path() и pathRegex() образуют единую группу включения (OR).
     * Файл попадает в результат, если совпал хотя бы один паттерн из обеих коллекций.
     */
    function testPathAndPathRegexCombined(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder
            ->in($this->fixtureDir)
            ->files()
            ->path('dir1')
            ->path('#dir2#')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder
            ->in($this->fixtureDir)
            ->files()
            ->path('dir1')
            ->pathRegex('#dir2#')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    /**
     * notName() и notNameRegex() образуют единую группу исключения (OR).
     * Файл исключается, если совпал хотя бы один паттерн из обеих коллекций.
     */
    function testNotNameAndNotNameRegexCombined(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder
            ->in($this->fixtureDir)
            ->files()
            ->notName('file1.txt')
            ->notName('/\.log$/')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder
            ->in($this->fixtureDir)
            ->files()
            ->notName('file1.txt')
            ->notNameRegex('/\.log$/')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    /**
     * notPath() и notPathRegex() образуют единую группу исключения (OR).
     * Файл исключается, если совпал хотя бы один паттерн из обеих коллекций.
     */
    function testNotPathAndNotPathRegexCombined(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder
            ->in($this->fixtureDir)
            ->files()
            ->notPath('dir1')
            ->notPath('#dir2#')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder
            ->in($this->fixtureDir)
            ->files()
            ->notPath('dir1')
            ->notPathRegex('#dir2#')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    /**
     * nameRegex() методы как единая группа включения (OR) +
     * notName() и notNameRegex() как единая группа исключения (OR).
     * Между группами - AND.
     */
    function testNameGroupAndNotNameGroupCombined(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder
            ->in($this->fixtureDir)
            ->files()
            ->name('/\.txt$/')
            ->name('/\.log$/')
            ->notName('deep.txt')
            ->notName('/old_/')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder
            ->in($this->fixtureDir)
            ->files()
            ->nameRegex('/\.txt$/')
            ->nameRegex('/\.log$/')
            ->notName('deep.txt')
            ->notNameRegex('/old_/')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    /**
     * path() и pathRegex() как единая группа включения (OR) +
     * notPath() и notPathRegex() как единая группа исключения (OR).
     * Между группами - AND.
     */
    function testPathGroupAndNotPathGroupCombined(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder
            ->in($this->fixtureDir)
            ->files()
            ->path('dir1')
            ->path('#dir2#')
            ->notPath('sub1')
            ->notPath('#\.js#')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder
            ->in($this->fixtureDir)
            ->files()
            ->path('dir1')
            ->pathRegex('#dir2#')
            ->notPath('sub1')
            ->notPathRegex('#\.js#')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testSortByName(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName();

        $winFinder = new WinDirFinder();
        $winFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName();

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->flatFixtureDir, false),
            $this->collectRelativePaths($winFinder, $this->flatFixtureDir, false)
        );
    }

    function testSortByNameNatural(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName(true);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName(true);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->flatFixtureDir, false),
            $this->collectRelativePaths($winFinder, $this->flatFixtureDir, false)
        );
    }

    function testSortCustom(): void
    {
        $sort = static function (\SplFileInfo $a, \SplFileInfo $b): int {
            return $a->getSize() <=> $b->getSize();
        };

        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->sizeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sort($sort);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->sizeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sort($sort);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->sizeFixtureDir, false),
            $this->collectRelativePaths($winFinder, $this->sizeFixtureDir, false)
        );
    }

    function testSortBySize(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->sizeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortBySize();

        $winFinder = new WinDirFinder();
        $winFinder->in($this->sizeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortBySize();

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->sizeFixtureDir, false),
            $this->collectRelativePaths($winFinder, $this->sizeFixtureDir, false)
        );
    }

    function testSortByModifiedTime(): void
    {
        $files = \glob($this->flatFixtureDir . '/*');
        $this->assertNotFalse($files);

        $files = \array_values($files);
        $baseTime = \time() - 3600;

        foreach ($files as $index => $file) {
            \touch($file, $baseTime + $index * 120);
        }

        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByModifiedTime();

        $winFinder = new WinDirFinder();
        $winFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByModifiedTime();

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->flatFixtureDir, false),
            $this->collectRelativePaths($winFinder, $this->flatFixtureDir, false)
        );
    }

    function testReverseSorting(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName()->reverseSorting();

        $winFinder = new WinDirFinder();
        $winFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName()->reverseSorting();

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->flatFixtureDir, false),
            $this->collectRelativePaths($winFinder, $this->flatFixtureDir, false)
        );
    }

    function testCountAndToArray(): void
    {
        $finder = new WinDirFinder();
        $finder->in($this->fixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $finder->toArray();

        $this->assertCount($finder->count(), $array);
        $this->assertSame(
            $this->collectRelativePaths($finder, $this->fixtureDir, true),
            $this->collectRelativePaths($array, $this->fixtureDir, true)
        );
    }

    function testYieldOutputs(): void
    {
        $finder = new WinDirFinder();
        $finder->in([$this->fixtureDir, $this->flatFixtureDir]);

        $outputs = \iterator_to_array($finder->yieldOutputs(), false);

        $this->assertCount(2, $outputs);

        foreach ($outputs as $output) {
            $this->assertInstanceOf(Output::class, $output);
            $this->assertNotSame('', $output->value);
        }
    }

    function testInInvalidDirThrows(): void
    {
        $finder = new WinDirFinder();

        $this->expectException(\InvalidArgumentException::class);

        $finder->in($this->fixtureDir . '/missing_dir');
    }

    function testInDuplicateDirThrows(): void
    {
        $finder = new WinDirFinder();
        $finder->in($this->fixtureDir);

        $this->expectException(\InvalidArgumentException::class);

        $finder->in($this->fixtureDir);
    }

    function testAddVCSPattern(): void
    {
        WinDirFinder::addVCSPattern('custom_vcs');

        $finder = new WinDirFinder();
        $finder->in($this->vcsFixtureDir)->files();

        $paths = $this->collectRelativePaths($finder, $this->vcsFixtureDir, true);

        $this->assertNotContains('custom_vcs/file.txt', $paths);
        $this->assertContains('regular/file.txt', $paths);
    }

    // ---------------------------------------------------------------------
    // Кейсы: имена начинающиеся с пробела " foo" (валидные),
    // с " .foo" (пробел + точка — скрытые) и ".foo" (скрытые).
    //
    // Правило ignoreDotFiles:
    //   - " foo"   — НЕ скрытый, не фильтруется;
    //   - " .foo"  — скрытый (пробел не отменяет точку), фильтруется;
    //   - ".foo"   — скрытый, фильтруется.
    //
    // Фикстуры создаются на лету, т.к. git не сохраняет имена с ведущим пробелом.
    // ---------------------------------------------------------------------

    function testIgnoreDotFilesDoesNotExcludeLeadingSpaceFiles(): void
    {
        $dir = $this->createSpaceFixtures();

        $finder = new WinDirFinder();
        $finder->in($dir)->files()->ignoreVCS(false)->ignoreDotFiles(true);

        $paths = $this->collectRelativePaths($finder, $dir, true);

        $this->assertContains('regular/file.txt', $paths);
        $this->assertContains('regular_file.txt', $paths);

        // Пробел в начале — валидное имя, НЕ должно фильтроваться
        $this->assertContains(' leading_space_file.txt', $paths);
        $this->assertContains(' leading_space_dir/inner.txt', $paths);

        // Пробел + точка — скрытые, должны фильтроваться
        $this->assertNotContains(' .space_dot_file.txt', $paths);
        $this->assertNotContains(' .space_dot_dir/inner.txt', $paths);

        // Просто точка — скрытые, должны фильтроваться
        $this->assertNotContains('.dot_file.txt', $paths);
        $this->assertNotContains('.dot_dir/inner.txt', $paths);
    }

    function testIgnoreDotFilesDisabledIncludesLeadingSpaceFiles(): void
    {
        $dir = $this->createSpaceFixtures();

        $finder = new WinDirFinder();
        $finder->in($dir)->files()->ignoreVCS(false)->ignoreDotFiles(false);

        $paths = $this->collectRelativePaths($finder, $dir, true);

        $this->assertContains('regular/file.txt', $paths);
        $this->assertContains('regular_file.txt', $paths);

        // при отключённом ignoreDotFiles все имена присутствуют
        $this->assertContains(' leading_space_file.txt', $paths);
        $this->assertContains(' leading_space_dir/inner.txt', $paths);
        $this->assertContains(' .space_dot_file.txt', $paths);
        $this->assertContains(' .space_dot_dir/inner.txt', $paths);
        $this->assertContains('.dot_file.txt', $paths);
        $this->assertContains('.dot_dir/inner.txt', $paths);
    }

    function testIgnoreDotFilesDoesNotExcludeLeadingSpaceDirs(): void
    {
        $dir = $this->createSpaceFixtures();

        $finder = new WinDirFinder();
        $finder->in($dir)->directories()->ignoreVCS(false)->ignoreDotFiles(true);

        $paths = $this->collectRelativePaths($finder, $dir, true);

        $this->assertContains('regular', $paths);

        // Пробел в начале — валидное имя, НЕ должно фильтроваться
        $this->assertContains(' leading_space_dir', $paths);

        // Пробел + точка и просто точка — скрытые
        $this->assertNotContains(' .space_dot_dir', $paths);
        $this->assertNotContains('.dot_dir', $paths);
    }

    function testIgnoreDotFilesDisabledIncludesLeadingSpaceDirs(): void
    {
        $dir = $this->createSpaceFixtures();

        $finder = new WinDirFinder();
        $finder->in($dir)->directories()->ignoreVCS(false)->ignoreDotFiles(false);

        $paths = $this->collectRelativePaths($finder, $dir, true);

        $this->assertContains('regular', $paths);
        $this->assertContains(' leading_space_dir', $paths);
        $this->assertContains(' .space_dot_dir', $paths);
        $this->assertContains('.dot_dir', $paths);
    }

    function testIgnoreDotFilesDoesNotExcludeLeadingSpaceInFilesAndDirsMode(): void
    {
        $dir = $this->createSpaceFixtures();

        $finder = new WinDirFinder();
        $finder->in($dir)->ignoreVCS(false)->ignoreDotFiles(true);

        $paths = $this->collectRelativePaths($finder, $dir, true);

        $this->assertContains('regular', $paths);
        $this->assertContains('regular_file.txt', $paths);
        $this->assertContains('regular/file.txt', $paths);

        // Пробел в начале — валидное имя, НЕ фильтруется
        $this->assertContains(' leading_space_dir', $paths);
        $this->assertContains(' leading_space_file.txt', $paths);
        $this->assertContains(' leading_space_dir/inner.txt', $paths);

        // Пробел + точка и просто точка — скрытые
        $this->assertNotContains(' .space_dot_dir', $paths);
        $this->assertNotContains(' .space_dot_file.txt', $paths);
        $this->assertNotContains(' .space_dot_dir/inner.txt', $paths);
        $this->assertNotContains('.dot_dir', $paths);
        $this->assertNotContains('.dot_file.txt', $paths);
        $this->assertNotContains('.dot_dir/inner.txt', $paths);
    }

    function testIgnoreDotFilesDisabledIncludesLeadingSpaceInFilesAndDirsMode(): void
    {
        $dir = $this->createSpaceFixtures();

        $finder = new WinDirFinder();
        $finder->in($dir)->ignoreVCS(false)->ignoreDotFiles(false);

        $paths = $this->collectRelativePaths($finder, $dir, true);

        $this->assertContains('regular', $paths);
        $this->assertContains('regular_file.txt', $paths);
        $this->assertContains('regular/file.txt', $paths);

        $this->assertContains(' leading_space_dir', $paths);
        $this->assertContains(' leading_space_file.txt', $paths);
        $this->assertContains(' leading_space_dir/inner.txt', $paths);

        $this->assertContains(' .space_dot_dir', $paths);
        $this->assertContains(' .space_dot_file.txt', $paths);
        $this->assertContains(' .space_dot_dir/inner.txt', $paths);

        $this->assertContains('.dot_dir', $paths);
        $this->assertContains('.dot_file.txt', $paths);
        $this->assertContains('.dot_dir/inner.txt', $paths);
    }
}