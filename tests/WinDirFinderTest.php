<?php
declare(strict_types=1);
namespace Inilim\Test;

use Inilim\WinDirFinder\Output;
use Inilim\WinDirFinder\WinDirFinder;
use PHPUnit\Framework\TestCase;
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

    /**
     * Рекурсивно удаляет директорию.
     */
    private function removeDir(string $dir): void
    {
        if (!\is_dir($dir)) {
            return;
        }

        $items = \scandir($dir);
        if (false === $items) {
            return;
        }

        foreach ($items as $item) {
            if ('.' === $item || '..' === $item) {
                continue;
            }

            $path = $dir . \DIRECTORY_SEPARATOR . $item;

            if (\is_dir($path)) {
                $this->removeDir($path);
            } else {
                \unlink($path);
            }
        }

        \rmdir($dir);
    }

    /**
     * Создает фикстуру "на лету": в git нельзя сохранить имена
     * файлов/папок с ведущим пробелом, поэтому создаём их при каждом тесте.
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

        // папка, имя которой начинается с пробела
        \mkdir($dir . '/ leading_space_dir', 0777, true);
        \file_put_contents($dir . '/ leading_space_dir/inner.txt', 'space dir');

        // файл, имя которого начинается с пробела
        \file_put_contents($dir . '/ leading_space_file.txt', 'space file');

        $this->spaceFixtureDir = $dir;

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

    private function newWinFinder(): WinDirFinder
    {
        return new WinDirFinder();
    }

    private function newSymfonyFinder(): Finder
    {
        return new Finder();
    }

    function testFiles(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->fixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->fixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testDirectories(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->fixtureDir)->directories()->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->fixtureDir)->directories()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testDefaultIgnoreDotFilesAndVCS(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->fixtureDir);

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->fixtureDir);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testIgnoreDotFiles(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->fixtureDir)->ignoreVCS(false);

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->fixtureDir)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testIgnoreVCS(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->fixtureDir)->ignoreDotFiles(false);

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->fixtureDir)->ignoreDotFiles(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testNameLiteral(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->fixtureDir)->name('file1.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->fixtureDir)->name('file1.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testNameArray(): void
    {
        $names = ['file1.txt', 'deep.txt'];

        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->fixtureDir)->name($names)->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->fixtureDir)->name($names)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testNameRegex(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->fixtureDir)->name('/\.txt$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->fixtureDir)->nameRegex('/\.txt$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testNotNameLiteral(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->fixtureDir)->notName('file2.log')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->fixtureDir)->notName('file2.log')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testNotNameRegex(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->fixtureDir)->notName('/\.log$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->fixtureDir)->notNameRegex('/\.log$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testPathLiteral(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->fixtureDir)->path('dir1')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->fixtureDir)->path('dir1')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testPathArray(): void
    {
        $paths = ['dir1', 'dir2'];

        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->fixtureDir)->path($paths)->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->fixtureDir)->path($paths)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testPathRegex(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->fixtureDir)->path('#sub1#')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->fixtureDir)->pathRegex('#sub1#')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testNotPathLiteral(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->fixtureDir)->notPath('dir2')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->fixtureDir)->notPath('dir2')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testNotPathRegex(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->fixtureDir)->notPath('#dir2#')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->fixtureDir)->notPathRegex('#dir2#')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testSortByName(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName();

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName();

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->flatFixtureDir, false),
            $this->collectRelativePaths($winFinder, $this->flatFixtureDir, false)
        );
    }

    function testSortByNameNatural(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName(true);

        $winFinder = $this->newWinFinder();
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

        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->sizeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sort($sort);

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->sizeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sort($sort);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->sizeFixtureDir, false),
            $this->collectRelativePaths($winFinder, $this->sizeFixtureDir, false)
        );
    }

    function testSortBySize(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->sizeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortBySize();

        $winFinder = $this->newWinFinder();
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

        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByModifiedTime();

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByModifiedTime();

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->flatFixtureDir, false),
            $this->collectRelativePaths($winFinder, $this->flatFixtureDir, false)
        );
    }

    function testReverseSorting(): void
    {
        $symfonyFinder = $this->newSymfonyFinder();
        $symfonyFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName()->reverseSorting();

        $winFinder = $this->newWinFinder();
        $winFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName()->reverseSorting();

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->flatFixtureDir, false),
            $this->collectRelativePaths($winFinder, $this->flatFixtureDir, false)
        );
    }

    function testCountAndToArray(): void
    {
        $finder = $this->newWinFinder();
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
        $finder = $this->newWinFinder();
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
        $finder = $this->newWinFinder();

        $this->expectException(\InvalidArgumentException::class);

        $finder->in($this->fixtureDir . '/missing_dir');
    }

    function testInDuplicateDirThrows(): void
    {
        $finder = $this->newWinFinder();
        $finder->in($this->fixtureDir);

        $this->expectException(\InvalidArgumentException::class);

        $finder->in($this->fixtureDir);
    }

    function testAddVCSPattern(): void
    {
        WinDirFinder::addVCSPattern('custom_vcs');

        $finder = $this->newWinFinder();
        $finder->in($this->vcsFixtureDir)->files();

        $paths = $this->collectRelativePaths($finder, $this->vcsFixtureDir, true);

        $this->assertNotContains('custom_vcs/file.txt', $paths);
        $this->assertContains('regular/file.txt', $paths);
    }

    // ---------------------------------------------------------------------
    // Кейсы: файлы и папки, имя которых начинается с пробела " name..."
    // Фикстуры создаются на лету, т.к. git не сохраняет такие имена.
    // ---------------------------------------------------------------------

    function testIgnoreDotFilesExcludesLeadingSpaceFiles(): void
    {
        $dir = $this->createSpaceFixtures();

        $finder = $this->newWinFinder();
        $finder->in($dir)->files()->ignoreVCS(false)->ignoreDotFiles(true);

        $paths = $this->collectRelativePaths($finder, $dir, true);

        $this->assertContains('regular/file.txt', $paths);
        $this->assertContains('regular_file.txt', $paths);

        // файлы/папки с ведущим пробелом должны быть отфильтрованы
        $this->assertNotContains(' leading_space_file.txt', $paths);
        $this->assertNotContains(' leading_space_dir/inner.txt', $paths);
    }

    function testIgnoreDotFilesDisabledIncludesLeadingSpaceFiles(): void
    {
        $dir = $this->createSpaceFixtures();

        $finder = $this->newWinFinder();
        $finder->in($dir)->files()->ignoreVCS(false)->ignoreDotFiles(false);

        $paths = $this->collectRelativePaths($finder, $dir, true);

        $this->assertContains('regular/file.txt', $paths);
        $this->assertContains('regular_file.txt', $paths);

        // при отключённом ignoreDotFiles файлы/папки с ведущим пробелом должны присутствовать
        $this->assertContains(' leading_space_file.txt', $paths);
        $this->assertContains(' leading_space_dir/inner.txt', $paths);
    }

    function testIgnoreDotFilesExcludesLeadingSpaceDirs(): void
    {
        $dir = $this->createSpaceFixtures();

        $finder = $this->newWinFinder();
        $finder->in($dir)->directories()->ignoreVCS(false)->ignoreDotFiles(true);

        $paths = $this->collectRelativePaths($finder, $dir, true);

        $this->assertContains('regular', $paths);
        $this->assertNotContains(' leading_space_dir', $paths);
    }

    function testIgnoreDotFilesDisabledIncludesLeadingSpaceDirs(): void
    {
        $dir = $this->createSpaceFixtures();

        $finder = $this->newWinFinder();
        $finder->in($dir)->directories()->ignoreVCS(false)->ignoreDotFiles(false);

        $paths = $this->collectRelativePaths($finder, $dir, true);

        $this->assertContains('regular', $paths);
        $this->assertContains(' leading_space_dir', $paths);
    }

    function testIgnoreDotFilesExcludesLeadingSpaceInFilesAndDirsMode(): void
    {
        $dir = $this->createSpaceFixtures();

        $finder = $this->newWinFinder();
        $finder->in($dir)->ignoreVCS(false)->ignoreDotFiles(true);

        $paths = $this->collectRelativePaths($finder, $dir, true);

        $this->assertContains('regular', $paths);
        $this->assertContains('regular_file.txt', $paths);
        $this->assertContains('regular/file.txt', $paths);

        $this->assertNotContains(' leading_space_dir', $paths);
        $this->assertNotContains(' leading_space_file.txt', $paths);
        $this->assertNotContains(' leading_space_dir/inner.txt', $paths);
    }

    function testIgnoreDotFilesDisabledIncludesLeadingSpaceInFilesAndDirsMode(): void
    {
        $dir = $this->createSpaceFixtures();

        $finder = $this->newWinFinder();
        $finder->in($dir)->ignoreVCS(false)->ignoreDotFiles(false);

        $paths = $this->collectRelativePaths($finder, $dir, true);

        $this->assertContains('regular', $paths);
        $this->assertContains('regular_file.txt', $paths);
        $this->assertContains('regular/file.txt', $paths);

        $this->assertContains(' leading_space_dir', $paths);
        $this->assertContains(' leading_space_file.txt', $paths);
        $this->assertContains(' leading_space_dir/inner.txt', $paths);
    }
}