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
    private string $comboFixtureDir;
    private string $deepFixtureDir;
    private ?string $spaceFixtureDir = null;

    protected function setUp(): void
    {
        if ('Windows' !== \PHP_OS_FAMILY) {
            $this->markTestSkipped('WinDirFinder requires Windows.');
        }

        $this->fixtureDir      = __DIR__ . '/fixtures';
        $this->flatFixtureDir  = __DIR__ . '/flat_fixtures';
        $this->sizeFixtureDir  = __DIR__ . '/size_fixtures';
        $this->vcsFixtureDir   = __DIR__ . '/vcs_fixtures';
        $this->comboFixtureDir = __DIR__ . '/combo_fixtures';
        $this->deepFixtureDir  = __DIR__ . '/deep_fixtures';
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

    // ---------------------------------------------------------------------
    // EXISTING TESTS
    // ---------------------------------------------------------------------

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

    // ---------------------------------------------------------------------
    // COMBO FIXTURES TESTS
    // ---------------------------------------------------------------------

    function testComboFilesOnly(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboDirsOnly(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->directories()->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->directories()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboDefaultIgnore(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboNamePhp(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('.php')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name('.php')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboNameJson(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('.json')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name('.json')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboNameMd(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('.md')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name('.md')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboNameRegexTest(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('/Test/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameRegex('/Test/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboNotNamePhp(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->notName('.php')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notName('.php')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboNotNameRegexTest(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->notName('/Test/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notNameRegex('/Test/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboPathSrc(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->path('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->path('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboPathConfig(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->path('config')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->path('config')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboPathDocs(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->path('docs')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->path('docs')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboPathRegexTest(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->path('#Tests#')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->pathRegex('#Tests#')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboNotPathVendor(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->notPath('vendor')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notPath('vendor')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboNotPathRegexDocs(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->notPath('#docs#')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notPathRegex('#docs#')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * name + path = AND между группами.
     * Файл должен соответствовать обоим условиям.
     */
    function testComboNamePhpAndPathSrc(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('.php')->path('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name('.php')->path('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * name + notPath = AND.
     * Файл должен соответствовать name и НЕ соответствовать notPath.
     */
    function testComboNamePhpAndNotPathVendor(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('.php')->notPath('vendor')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name('.php')->notPath('vendor')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * notName + path = AND.
     * Файл должен соответствовать path и НЕ соответствовать notName.
     */
    function testComboNotNamePhpAndPathSrc(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->notName('View')->path('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notName('View')->path('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * Все 4 name-фильтра: name, nameRegex, notName, notNameRegex.
     * name + nameRegex = OR (включение), notName + notNameRegex = OR (исключение).
     * Между группами - AND.
     */
    function testComboAllNameFilters(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()
            ->name('.php')
            ->name('/Test/')
            ->notName('View')
            ->notName('/Controller/')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()
            ->name('.php')
            ->nameRegex('/Test/')
            ->notName('View')
            ->notNameRegex('/Controller/')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * Все 4 path-фильтра: path, pathRegex, notPath, notPathRegex.
     * path + pathRegex = OR (включение), notPath + notPathRegex = OR (исключение).
     * Между группами - AND.
     */
    function testComboAllPathFilters(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()
            ->path('src')
            ->path('#config#')
            ->notPath('vendor')
            ->notPath('#docs#')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()
            ->path('src')
            ->pathRegex('#config#')
            ->notPath('vendor')
            ->notPathRegex('#docs#')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * Все 8 фильтров вместе: name + nameRegex + notName + notNameRegex +
     * path + pathRegex + notPath + notPathRegex.
     */
    function testComboAllFilters(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()
            ->name('.php')
            ->name('.json')
            ->notName('bootstrap')
            ->notName('/\.env/')
            ->path('src')
            ->path('#config#')
            ->notPath('vendor')
            ->notPath('#Tests#')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()
            ->name('.php')
            ->name('.json')
            ->notName('bootstrap')
            ->notNameRegex('/\.env/')
            ->path('src')
            ->pathRegex('#config#')
            ->notPath('vendor')
            ->notPathRegex('#Tests#')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboSortByName(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName();

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName();

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, false),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, false)
        );
    }

    function testComboSortByNameNatural(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName(true);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName(true);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, false),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, false)
        );
    }

    function testComboSortBySize(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortBySize();

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortBySize();

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, false),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, false)
        );
    }

    function testComboReverseSortByName(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName()->reverseSorting();

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName()->reverseSorting();

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, false),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, false)
        );
    }

    /**
     * ignoreDotFiles(true) + name filters.
     * Скрытые файлы исключаются ДО применения name-фильтров.
     */
    function testComboIgnoreDotFilesWithFilters(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('.php')->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name('.php')->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboCountFilesOnly(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            \count($wf->toArray()),
            $wf->count()
        );
    }

    function testComboCountDirsOnly(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->directories()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            \count($wf->toArray()),
            $wf->count()
        );
    }

    function testComboCountAll(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            \count($wf->toArray()),
            $wf->count()
        );
    }

    function testComboToArrayFilesOnly(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();

        $this->assertNotEmpty($array);
        $this->assertCount($wf->count(), $array);

        foreach ($array as $item) {
            $this->assertInstanceOf(\SplFileInfo::class, $item);
        }
    }

    /**
     * Паттерн, который не совпадает ни с одним файлом, должен дать пустой результат.
     */
    function testComboEmptyResult(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('nonexistent_xyz_123')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name('nonexistent_xyz_123')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame([], $this->collectRelativePaths($sf, $this->comboFixtureDir, true));
        $this->assertSame([], $this->collectRelativePaths($wf, $this->comboFixtureDir, true));
        $this->assertSame(0, $wf->count());
    }

    // ---------------------------------------------------------------------
    // DEEP FIXTURES TESTS
    // ---------------------------------------------------------------------

    function testDeepNestedFiles(): void
    {
        $sf = new Finder();
        $sf->in($this->deepFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->deepFixtureDir, true),
            $this->collectRelativePaths($wf, $this->deepFixtureDir, true)
        );
    }

    function testDeepNestedDirs(): void
    {
        $sf = new Finder();
        $sf->in($this->deepFixtureDir)->directories()->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->directories()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->deepFixtureDir, true),
            $this->collectRelativePaths($wf, $this->deepFixtureDir, true)
        );
    }

    function testDeepPathFilter(): void
    {
        $sf = new Finder();
        $sf->in($this->deepFixtureDir)->files()->path('level3')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->files()->path('level3')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->deepFixtureDir, true),
            $this->collectRelativePaths($wf, $this->deepFixtureDir, true)
        );
    }

    function testDeepNotPathFilter(): void
    {
        $sf = new Finder();
        $sf->in($this->deepFixtureDir)->files()->notPath('level2')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->files()->notPath('level2')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->deepFixtureDir, true),
            $this->collectRelativePaths($wf, $this->deepFixtureDir, true)
        );
    }

    function testDeepSortByName(): void
    {
        $sf = new Finder();
        $sf->in($this->deepFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName();

        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName();

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->deepFixtureDir, false),
            $this->collectRelativePaths($wf, $this->deepFixtureDir, false)
        );
    }

    // ---------------------------------------------------------------------
    // EXTENDED FLAT/SIZE TESTS
    // ---------------------------------------------------------------------

    function testSortByNameNaturalExtended(): void
    {
        $sf = new Finder();
        $sf->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName(true);

        $wf = new WinDirFinder();
        $wf->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName(true);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->flatFixtureDir, false),
            $this->collectRelativePaths($wf, $this->flatFixtureDir, false)
        );
    }

    function testSortByNameExtended(): void
    {
        $sf = new Finder();
        $sf->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName();

        $wf = new WinDirFinder();
        $wf->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName();

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->flatFixtureDir, false),
            $this->collectRelativePaths($wf, $this->flatFixtureDir, false)
        );
    }

    function testReverseSortByNameNaturalExtended(): void
    {
        $sf = new Finder();
        $sf->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName(true)->reverseSorting();

        $wf = new WinDirFinder();
        $wf->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName(true)->reverseSorting();

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->flatFixtureDir, false),
            $this->collectRelativePaths($wf, $this->flatFixtureDir, false)
        );
    }

    function testSortBySizeExtended(): void
    {
        $sf = new Finder();
        $sf->in($this->sizeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortBySize();

        $wf = new WinDirFinder();
        $wf->in($this->sizeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortBySize();

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->sizeFixtureDir, false),
            $this->collectRelativePaths($wf, $this->sizeFixtureDir, false)
        );
    }

    function testReverseSortBySizeExtended(): void
    {
        $sf = new Finder();
        $sf->in($this->sizeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortBySize()->reverseSorting();

        $wf = new WinDirFinder();
        $wf->in($this->sizeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortBySize()->reverseSorting();

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->sizeFixtureDir, false),
            $this->collectRelativePaths($wf, $this->sizeFixtureDir, false)
        );
    }

    // ---------------------------------------------------------------------
    // MULTI IN() TESTS
    // ---------------------------------------------------------------------

    function testMultipleInWithFilters(): void
    {
        $dirs = [$this->fixtureDir, $this->comboFixtureDir];

        $sf = new Finder();
        $sf->in($dirs)->files()->name('.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($dirs)->files()->name('.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectMultiRelativePaths($sf, $dirs, true),
            $this->collectMultiRelativePaths($wf, $dirs, true)
        );
    }

    function testMultipleInWithSort(): void
    {
        $dirs = [$this->flatFixtureDir, $this->sizeFixtureDir];

        $sf = new Finder();
        $sf->in($dirs)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName();

        $wf = new WinDirFinder();
        $wf->in($dirs)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName();

        $this->assertSame(
            $this->collectMultiRelativePaths($sf, $dirs, false),
            $this->collectMultiRelativePaths($wf, $dirs, false)
        );
    }

    function testMultipleInCountAndToArray(): void
    {
        $dirs = [$this->fixtureDir, $this->comboFixtureDir];

        $wf = new WinDirFinder();
        $wf->in($dirs)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();

        $this->assertCount($wf->count(), $array);
    }

    // ---------------------------------------------------------------------
    // MULTIPLE PATTERNS TESTS
    // ---------------------------------------------------------------------

    /**
     * Множественные name() паттерны образуют OR-группу.
     */
    function testComboNameMultiplePatterns(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name(['.php', '.json'])->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name(['.php', '.json'])->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * Множественные notName() паттерны образуют OR-группу исключения.
     */
    function testComboNotNameMultiplePatterns(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->notName(['.php', '.json'])->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notName(['.php', '.json'])->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * Множественные path() паттерны образуют OR-группу.
     */
    function testComboPathMultiplePatterns(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->path(['src', 'config'])->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->path(['src', 'config'])->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * Множественные notPath() паттерны образуют OR-группу исключения.
     */
    function testComboNotPathMultiplePatterns(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->notPath(['vendor', 'docs'])->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notPath(['vendor', 'docs'])->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * Множественные nameRegex() паттерны образуют OR-группу.
     */
    function testComboNameRegexMultiplePatterns(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name(['/\.php$/', '/\.json$/'])->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameRegex(['/\.php$/', '/\.json$/'])->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * Множественные notNameRegex() паттерны образуют OR-группу исключения.
     */
    function testComboNotNameRegexMultiplePatterns(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->notName(['/\.php$/', '/\.json$/'])->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notNameRegex(['/\.php$/', '/\.json$/'])->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    // ---------------------------------------------------------------------
    // EDGE CASES
    // ---------------------------------------------------------------------

    /**
     * Имена со спецсимволами: дефис, подчёркивание, точки.
     */
    function testNameWithSpecialChars(): void
    {
        $sf = new Finder();
        $sf->in($this->fixtureDir)->files()->name('file.with.dots')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->files()->name('file.with.dots')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->fixtureDir, true),
            $this->collectRelativePaths($wf, $this->fixtureDir, true)
        );

        // дефис
        $sf2 = new Finder();
        $sf2->in($this->fixtureDir)->files()->name('file_with-dash')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf2 = new WinDirFinder();
        $wf2->in($this->fixtureDir)->files()->name('file_with-dash')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf2, $this->fixtureDir, true),
            $this->collectRelativePaths($wf2, $this->fixtureDir, true)
        );
    }

    function testReverseSortBySize(): void
    {
        $sf = new Finder();
        $sf->in($this->sizeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortBySize()->reverseSorting();

        $wf = new WinDirFinder();
        $wf->in($this->sizeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortBySize()->reverseSorting();

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->sizeFixtureDir, false),
            $this->collectRelativePaths($wf, $this->sizeFixtureDir, false)
        );
    }

    function testReverseSortCustom(): void
    {
        $sort = static function (\SplFileInfo $a, \SplFileInfo $b): int {
            return \strcasecmp($a->getFilename(), $b->getFilename());
        };

        $sf = new Finder();
        $sf->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sort($sort)->reverseSorting();

        $wf = new WinDirFinder();
        $wf->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sort($sort)->reverseSorting();

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->flatFixtureDir, false),
            $this->collectRelativePaths($wf, $this->flatFixtureDir, false)
        );
    }

    function testYieldOutputsSingleDir(): void
    {
        $finder = new WinDirFinder();
        $finder->in($this->comboFixtureDir);

        $outputs = \iterator_to_array($finder->yieldOutputs(), false);

        $this->assertCount(1, $outputs);
        $this->assertInstanceOf(Output::class, $outputs[0]);
        $this->assertNotSame('', $outputs[0]->value);
    }

    /**
     * FILES_AND_DIRS режим со всеми фильтрами.
     */
    function testFilesAndDirsAllFiltersOnCombo(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)
            ->name('.php')
            ->name('.json')
            ->notName('bootstrap')
            ->path('src')
            ->path('#config#')
            ->notPath('vendor')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)
            ->name('.php')
            ->name('.json')
            ->notName('bootstrap')
            ->path('src')
            ->pathRegex('#config#')
            ->notPath('vendor')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * @param iterable<\SplFileInfo> $finder
     * @param string[] $baseDirs
     * @return string[]
     */
    private function collectMultiRelativePaths(iterable $finder, array $baseDirs, bool $sort): array
    {
        $paths = [];
        $normalizedBases = [];

        foreach ($baseDirs as $baseDir) {
            $realBase = \realpath($baseDir);
            if (false === $realBase) {
                $realBase = $baseDir;
            }
            $normalizedBases[] = \str_replace('\\', '/', \strtolower($realBase));
        }

        foreach ($finder as $file) {
            $realPath = $file->getRealPath();
            if (false === $realPath) {
                $realPath = $file->getPathname();
            }
            $path = \str_replace('\\', '/', \strtolower($realPath));

            $rel = $file->getFilename();
            foreach ($normalizedBases as $base) {
                if (\str_starts_with($path, $base . '/')) {
                    $rel = \substr($path, \strlen($base) + 1);
                    break;
                }
            }
            $paths[] = $rel;
        }

        if ($sort) {
            \sort($paths);
        }

        return $paths;
    }
}