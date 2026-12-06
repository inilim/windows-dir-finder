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
    private string $unicodeFixtureDir;
    private ?string $spaceFixtureDir = null;

    protected function setUp(): void
    {
        if ('Windows' !== \PHP_OS_FAMILY) {
            $this->markTestSkipped('WinDirFinder requires Windows.');
        }

        $this->fixtureDir        = __DIR__ . '/fixtures';
        $this->flatFixtureDir    = __DIR__ . '/flat_fixtures';
        $this->sizeFixtureDir    = __DIR__ . '/size_fixtures';
        $this->vcsFixtureDir     = __DIR__ . '/vcs_fixtures';
        $this->comboFixtureDir   = __DIR__ . '/combo_fixtures';
        $this->deepFixtureDir    = __DIR__ . '/deep_fixtures';
        $this->unicodeFixtureDir = __DIR__ . '/unicode_fixtures';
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

    // =====================================================================
    // BASIC TESTS
    // =====================================================================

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

    // =====================================================================
    // NAME FILTER TESTS
    // =====================================================================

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

    // =====================================================================
    // PATH FILTER TESTS
    // =====================================================================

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

    // =====================================================================
    // COMBINED FILTER TESTS (existing fixtures)
    // =====================================================================

    /**
     * name() и nameRegex() образуют единую группу включения (OR).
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
     * nameRegex() как группа включения (OR) +
     * notName() + notNameRegex() как группа исключения (OR). Между группами - AND.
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
     * path() + pathRegex() как группа включения (OR) +
     * notPath() + notPathRegex() как группа исключения (OR). Между группами - AND.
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

    // =====================================================================
    // SORT TESTS (flat directory - SF and WF sort order match)
    // =====================================================================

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

    // =====================================================================
    // COUNT / ARRAY / OUTPUT TESTS
    // =====================================================================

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

    // =====================================================================
    // EXCEPTION TESTS
    // =====================================================================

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

    // =====================================================================
    // VCS TESTS
    // =====================================================================

    function testAddVCSPattern(): void
    {
        WinDirFinder::addVCSPattern('custom_vcs');

        $finder = new WinDirFinder();
        $finder->in($this->vcsFixtureDir)->files();

        $paths = $this->collectRelativePaths($finder, $this->vcsFixtureDir, true);

        $this->assertNotContains('custom_vcs/file.txt', $paths);
        $this->assertContains('regular/file.txt', $paths);
    }

    // =====================================================================
    // LEADING SPACE TESTS
    // =====================================================================

    function testIgnoreDotFilesDoesNotExcludeLeadingSpaceFiles(): void
    {
        $dir = $this->createSpaceFixtures();

        $finder = new WinDirFinder();
        $finder->in($dir)->files()->ignoreVCS(false)->ignoreDotFiles(true);

        $paths = $this->collectRelativePaths($finder, $dir, true);

        $this->assertContains('regular/file.txt', $paths);
        $this->assertContains('regular_file.txt', $paths);

        $this->assertContains(' leading_space_file.txt', $paths);
        $this->assertContains(' leading_space_dir/inner.txt', $paths);

        $this->assertNotContains(' .space_dot_file.txt', $paths);
        $this->assertNotContains(' .space_dot_dir/inner.txt', $paths);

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
        $this->assertContains(' leading_space_dir', $paths);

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

        $this->assertContains(' leading_space_dir', $paths);
        $this->assertContains(' leading_space_file.txt', $paths);
        $this->assertContains(' leading_space_dir/inner.txt', $paths);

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

    // =====================================================================
    // COMBO FIXTURE TESTS — BASELINE (SF comparison)
    // =====================================================================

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

    function testIgnoreDotFilesTrueOnCombo(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->ignoreVCS(false);

        $sfPaths = $this->collectRelativePaths($sf, $this->comboFixtureDir, true);
        $wfPaths = $this->collectRelativePaths($wf, $this->comboFixtureDir, true);

        $this->assertSame($sfPaths, $wfPaths);

        // .env and .htaccess are hidden - must not appear
        $this->assertNotContains('.env', $wfPaths);
        $this->assertNotContains('.htaccess', $wfPaths);
    }

    // =====================================================================
    // COMBO FIXTURE — NAME FILTERS (SF comparison with glob adjustment)
    // =====================================================================

    /**
     * WF name('.php') = substring.  SF name('*.php') = glob with wildcard.
     * Both match all files whose basename contains '.php'.
     */
    function testComboNamePhp(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('*.php')->ignoreDotFiles(false)->ignoreVCS(false);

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
        $sf->in($this->comboFixtureDir)->files()->name('*.json')->ignoreDotFiles(false)->ignoreVCS(false);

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
        $sf->in($this->comboFixtureDir)->files()->name('*.md')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name('.md')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * Regex matching: both SF and WF use regex when pattern starts with delimiter.
     */
    function testComboNameRegexTest(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('/Spec/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameRegex('/Spec/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboNotNamePhp(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->notName('*.php')->ignoreDotFiles(false)->ignoreVCS(false);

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
        $sf->in($this->comboFixtureDir)->files()->notName('/Spec/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notNameRegex('/Spec/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    // =====================================================================
    // COMBO FIXTURE — PATH FILTERS (SF comparison, same behavior)
    // =====================================================================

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

    // =====================================================================
    // COMBO FIXTURE — CROSS-GROUP COMBINATIONS (SF comparison)
    // =====================================================================

    /**
     * name + path = AND between groups.
     * WF: name('.php') + path('src').
     * SF: name('*.php') + path('src').
     */
    function testComboNamePhpAndPathSrc(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('*.php')->path('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name('.php')->path('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * name + notPath = AND.
     * WF: name('.php') + notPath('vendor').
     * SF: name('*.php') + notPath('vendor').
     */
    function testComboNamePhpAndNotPathVendor(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('*.php')->notPath('vendor')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name('.php')->notPath('vendor')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * notName + path = AND.
     * WF: notName('View') (substring) + path('src').
     * SF: notName('*View*') (glob with wildcard) + path('src').
     */
    function testComboNotNamePhpAndPathSrc(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->notName('*View*')->path('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notName('View')->path('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * All 4 name filters together:
     *   name('.php') + nameRegex('/Spec/') = OR inclusion
     *   notName('View') + notNameRegex('/Controller/') = OR exclusion
     *   Between groups: AND
     *
     * SF equivalent:
     *   name('*.php') + name('/Spec/') = OR inclusion
     *   notName('*View*') + notName('/Controller/') = OR exclusion
     */
    function testComboAllNameFilters(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()
            ->name('*.php')
            ->name('/Spec/')
            ->notName('*View*')
            ->notName('/Controller/')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()
            ->name('.php')
            ->nameRegex('/Spec/')
            ->notName('View')
            ->notNameRegex('/Controller/')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    /**
     * All 4 path filters together:
     *   path('src') + pathRegex('#config#') = OR inclusion
     *   notPath('vendor') + notPathRegex('#docs#') = OR exclusion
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
     * All 8 filters at once:
     *   name('.php') + name('.json') + notName('bootstrap') + notNameRegex('/\.env/')
     *   + path('src') + pathRegex('#config#') + notPath('vendor') + notPathRegex('#Tests#')
     */
    function testComboAllFilters(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()
            ->name('*.php')
            ->name('*.json')
            ->notName('*bootstrap*')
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

    /**
     * ignoreDotFiles(true) + name filter.
     * Hidden files excluded BEFORE name filter application.
     */
    function testComboIgnoreDotFilesWithFilters(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('*.php')->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name('.php')->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    // =====================================================================
    // COMBO FIXTURE — COUNT / ARRAY
    // =====================================================================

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
     * Pattern that matches nothing should yield empty result.
     */
    function testComboEmptyResult(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('*nonexistent_xyz_123*')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name('nonexistent_xyz_123')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame([], $this->collectRelativePaths($sf, $this->comboFixtureDir, true));
        $this->assertSame([], $this->collectRelativePaths($wf, $this->comboFixtureDir, true));
        $this->assertSame(0, $wf->count());
    }

    // =====================================================================
    // COMBO FIXTURE — MULTIPLE PATTERNS (OR logic)
    // =====================================================================

    /**
     * Multiple name() patterns form OR group.
     * WF: name(['.php', '.json']) — substring.
     * SF: name(['*.php', '*.json']) — glob with wildcards.
     */
    function testComboNameMultiplePatterns(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name(['*.php', '*.json'])->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name(['.php', '.json'])->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboNotNameMultiplePatterns(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->notName(['*.php', '*.json'])->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notName(['.php', '.json'])->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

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

    // =====================================================================
    // COMBO FIXTURE — FILES_AND_DIRS mode with all filters
    // =====================================================================

    function testFilesAndDirsAllFiltersOnCombo(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)
            ->name('*.php')
            ->name('*.json')
            ->notName('*bootstrap*')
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

    // =====================================================================
    // COMBO FIXTURE — SORT VERIFICATION (WF-only, no SF comparison)
    // SF sortByName sorts by full path, WF by basename — different for nested dirs.
    // =====================================================================

    function testComboSortByNameVerification(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName();

        $array = $wf->toArray();
        $this->assertNotEmpty($array);

        $names = [];
        foreach ($array as $f) {
            $names[] = $f->output_filename;
        }

        // Verify sorted by basename (case-insensitive)
        for ($i = 1, $count = \count($names); $i < $count; $i++) {
            $this->assertLessThanOrEqual(
                0,
                \strcasecmp($names[$i - 1], $names[$i]),
                \sprintf('sortByName: "%s" should be <= "%s"', $names[$i - 1], $names[$i])
            );
        }
    }

    function testComboSortByNameNaturalVerification(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName(true);

        $array = $wf->toArray();
        $this->assertNotEmpty($array);

        $names = [];
        foreach ($array as $f) {
            $names[] = $f->output_filename;
        }

        for ($i = 1, $count = \count($names); $i < $count; $i++) {
            $this->assertLessThanOrEqual(
                0,
                \strnatcasecmp($names[$i - 1], $names[$i]),
                \sprintf('sortByName(natural): "%s" should be <= "%s"', $names[$i - 1], $names[$i])
            );
        }
    }

    function testComboSortBySizeVerification(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortBySize();

        $array = $wf->toArray();
        $this->assertNotEmpty($array);

        for ($i = 1, $count = \count($array); $i < $count; $i++) {
            $prevSize = $array[$i - 1]->output_size ?? $array[$i - 1]->getSize();
            $currSize = $array[$i]->output_size ?? $array[$i]->getSize();
            $this->assertLessThanOrEqual(
                $currSize,
                $prevSize,
                \sprintf('sortBySize: %d should be <= %d', $prevSize, $currSize)
            );
        }
    }

    function testComboReverseSortByNameVerification(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName()->reverseSorting();

        $array = $wf->toArray();
        $this->assertNotEmpty($array);

        $names = [];
        foreach ($array as $f) {
            $names[] = $f->output_filename;
        }

        // Reverse sorted: each element should be >= next
        for ($i = 1, $count = \count($names); $i < $count; $i++) {
            $this->assertGreaterThanOrEqual(
                0,
                \strcasecmp($names[$i - 1], $names[$i]),
                \sprintf('reverseSorting: "%s" should be >= "%s"', $names[$i - 1], $names[$i])
            );
        }
    }

    // =====================================================================
    // DEEP FIXTURE TESTS
    // =====================================================================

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

    // =====================================================================
    // EXTENDED SORT TESTS (flat directories, SF comparison safe)
    // =====================================================================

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

    // =====================================================================
    // MULTI-IN TESTS
    // =====================================================================

    /**
     * Multiple in() directories with name filter.
     * WF name('.txt') = substring. SF name('*.txt') = glob.
     */
    function testMultipleInWithFilters(): void
    {
        $dirs = [$this->fixtureDir, $this->comboFixtureDir];

        $sf = new Finder();
        $sf->in($dirs)->files()->name('*.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($dirs)->files()->name('.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectMultiRelativePaths($sf, $dirs, true),
            $this->collectMultiRelativePaths($wf, $dirs, true)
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

    // =====================================================================
    // SPECIAL CHARACTER FILENAME TESTS (SF comparison)
    // =====================================================================

    /**
     * Verifies that files with special ASCII characters in names
     * are found by both finders identically.
     * Special chars: ( ) [ ] + @ ~
     */
    function testSpecialCharFiles(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $sfPaths = $this->collectRelativePaths($sf, $this->comboFixtureDir, true);
        $wfPaths = $this->collectRelativePaths($wf, $this->comboFixtureDir, true);

        $this->assertSame($sfPaths, $wfPaths);

        // Verify all special char files are found
        $this->assertContains('(copy).txt', $wfPaths);
        $this->assertContains('[backup].txt', $wfPaths);
        $this->assertContains('file+plus.txt', $wfPaths);
        $this->assertContains('file@at.txt', $wfPaths);
        $this->assertContains('backup~.txt', $wfPaths);
    }

    /**
     * name() filter with special chars in filenames.
     * WF name('+') — substring. SF name('*+*') — glob with wildcard.
     */
    function testNameWithSpecialChars(): void
    {
        // substring '+' in filename
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('*+*')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name('+')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );

        // substring '@' in filename
        $sf2 = new Finder();
        $sf2->in($this->comboFixtureDir)->files()->name('*@*')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf2 = new WinDirFinder();
        $wf2->in($this->comboFixtureDir)->files()->name('@')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf2, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf2, $this->comboFixtureDir, true)
        );

        // substring '~' in filename
        $sf3 = new Finder();
        $sf3->in($this->comboFixtureDir)->files()->name('*~*')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf3 = new WinDirFinder();
        $wf3->in($this->comboFixtureDir)->files()->name('~')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf3, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf3, $this->comboFixtureDir, true)
        );

        // substring 'copy' in filename — should match '(copy).txt'
        $sf4 = new Finder();
        $sf4->in($this->comboFixtureDir)->files()->name('*copy*')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf4 = new WinDirFinder();
        $wf4->in($this->comboFixtureDir)->files()->name('copy')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf4, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf4, $this->comboFixtureDir, true)
        );
    }

    // =====================================================================
    // UNICODE FIXTURE TESTS (WF-only: dir output encoding != readdir encoding)
    //
    // On Windows, `dir` outputs Cyrillic in CP866 (OEM) while PHP's readdir
    // returns filenames in Windows-1251 (ANSI). These are different byte
    // sequences for the same filename, so SF/WF byte-level comparison
    // is unreliable for non-ASCII names.
    // =====================================================================

    /**
     * Verifies WF finds all Unicode-named files.
     * Does not compare with SF due to encoding differences.
     */
    function testUnicodeFilesAreFound(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->unicodeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();

        // 6 files in unicode_fixtures
        $this->assertCount(6, $array);

        foreach ($array as $entry) {
            $this->assertInstanceOf(\SplFileInfo::class, $entry);
            $this->assertFalse($entry->output_is_dir);
            $this->assertNotNull($entry->output_size);
            $this->assertInstanceOf(\DateTimeImmutable::class, $entry->output_modified_at);
        }
    }

    /**
     * name('.txt') on Unicode fixtures: should match all .txt files
     * regardless of the non-ASCII prefix, because '.txt' is pure ASCII
     * and matches in any single-byte encoding.
     */
    function testUnicodeNameFilter(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->unicodeFixtureDir)->files()->name('.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();

        // .txt files: файл.txt, données.txt, naïve.txt
        $this->assertCount(3, $array);

        foreach ($array as $entry) {
            // .txt is ASCII — guaranteed present in output_filename bytes
            $this->assertStringContainsString('.txt', $entry->output_filename);
        }
    }

    /**
     * name('.json') on Unicode fixtures.
     */
    function testUnicodeNameJsonFilter(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->unicodeFixtureDir)->files()->name('.json')->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();

        // данные.json
        $this->assertCount(1, $array);
        $this->assertStringContainsString('.json', $array[0]->output_filename);
    }

    /**
     * name('.php') on Unicode fixtures.
     */
    function testUnicodeNamePhpFilter(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->unicodeFixtureDir)->files()->name('.php')->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();

        // сервис.php
        $this->assertCount(1, $array);
        $this->assertStringContainsString('.php', $array[0]->output_filename);
    }

    /**
     * name('.md') on Unicode fixtures.
     */
    function testUnicodeNameMdFilter(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->unicodeFixtureDir)->files()->name('.md')->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();

        // café.md
        $this->assertCount(1, $array);
        $this->assertStringContainsString('.md', $array[0]->output_filename);
    }

    /**
     * notName('.txt') on Unicode fixtures: excludes .txt, keeps others.
     */
    function testUnicodeNotNameFilter(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->unicodeFixtureDir)->files()->notName('.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();

        // non-txt: данные.json, сервис.php, café.md = 3 files
        $this->assertCount(3, $array);

        foreach ($array as $entry) {
            $this->assertStringNotContainsString('.txt', $entry->output_filename);
        }
    }

    function testUnicodeCountAndToArray(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->unicodeFixtureDir)->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();
        $this->assertCount($wf->count(), $array);
        $this->assertNotEmpty($array);
    }

    /**
     * sortBySize on Unicode fixtures — verifies ordering is correct.
     */
    function testUnicodeSortBySize(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->unicodeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortBySize();

        $array = $wf->toArray();
        $this->assertCount(6, $array);

        for ($i = 1, $count = \count($array); $i < $count; $i++) {
            $prevSize = $array[$i - 1]->output_size ?? $array[$i - 1]->getSize();
            $currSize = $array[$i]->output_size ?? $array[$i]->getSize();
            $this->assertLessThanOrEqual($currSize, $prevSize);
        }
    }

    // =====================================================================
    // MISC
    // =====================================================================

    function testYieldOutputsSingleDir(): void
    {
        $finder = new WinDirFinder();
        $finder->in($this->comboFixtureDir);

        $outputs = \iterator_to_array($finder->yieldOutputs(), false);

        $this->assertCount(1, $outputs);
        $this->assertInstanceOf(Output::class, $outputs[0]);
        $this->assertNotSame('', $outputs[0]->value);
    }
}
