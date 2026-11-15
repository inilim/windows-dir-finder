<?php

declare(strict_types=1);

namespace Inilim\Test;

use Inilim\WinDirFinder\WinDirFinder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

final class WinDirFinderTest extends TestCase
{
    private string $fixtureDir;
    private string $flatFixtureDir;

    protected function setUp(): void
    {
        if ('Windows' !== \PHP_OS_FAMILY) {
            $this->markTestSkipped('WinDirFinder requires Windows.');
        }

        $this->fixtureDir = __DIR__ . '/fixtures_' . \uniqid();
        $this->createFixtures($this->fixtureDir);

        $this->flatFixtureDir = __DIR__ . '/flat_fixtures_' . \uniqid();
        $this->createFlatFixtures($this->flatFixtureDir);
    }

    protected function tearDown(): void
    {
        if (isset($this->fixtureDir) && \is_dir($this->fixtureDir)) {
            $this->deleteDir($this->fixtureDir);
        }
        if (isset($this->flatFixtureDir) && \is_dir($this->flatFixtureDir)) {
            $this->deleteDir($this->flatFixtureDir);
        }
    }

    private function createFixtures(string $dir): void
    {
        \mkdir($dir, 0777, true);
        
        \mkdir($dir . '/.hidden_dir');
        \file_put_contents($dir . '/.hidden_dir/inner.txt', 'hidden inner 123');
        \file_put_contents($dir . '/.hidden_file.txt', 'hidden file 12345');

        \mkdir($dir . '/.git');
        \file_put_contents($dir . '/.git/config', 'git config');

        \mkdir($dir . '/dir1');
        \file_put_contents($dir . '/dir1/file1.txt', 'file1');
        \file_put_contents($dir . '/dir1/file2.log', 'file2 log data');
        
        \mkdir($dir . '/dir1/sub1');
        \file_put_contents($dir . '/dir1/sub1/deep.txt', 'deep');

        \mkdir($dir . '/dir2');
        \file_put_contents($dir . '/dir2/test.php', '<?php // test');
        \file_put_contents($dir . '/dir2/test.js', 'console.log("test");');

        \mkdir($dir . '/empty_dir');

        \file_put_contents($dir . '/file with spaces.txt', 'spaces');
        \file_put_contents($dir . '/large_file.bin', \str_repeat('A', 1024));
        \file_put_contents($dir . '/small_file.bin', '1234567890');

        $oldFile = $dir . '/dir1/old_file.txt';
        \file_put_contents($oldFile, 'old');
        \touch($oldFile, \time() - 3600);
    }

    private function createFlatFixtures(string $dir): void
    {
        \mkdir($dir, 0777, true);
        \file_put_contents($dir . '/zebra.txt', 'z');
        \file_put_contents($dir . '/apple.txt', 'a');
        \file_put_contents($dir . '/mango.txt', 'm');
        \file_put_contents($dir . '/banana.txt', 'b');
    }

    private function deleteDir(string $dir): void
    {
        $it = new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS);
        $files = new \RecursiveIteratorIterator($it, \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            if ($file->isDir()) {
                \rmdir($file->getRealPath());
            } else {
                \unlink($file->getRealPath());
            }
        }
        \rmdir($dir);
    }

    /**
     * @param iterable<\SplFileInfo> $finder
     * @return string[]
     */
    private function getRelativePaths(iterable $finder, string $baseDir): array
    {
        $paths = [];
        $baseDir = \str_replace('\\', '/', \strtolower(\realpath($baseDir)));
        foreach ($finder as $file) {
            $realPath = $file->getRealPath();
            if (!$realPath) {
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
        \sort($paths);
        return $paths;
    }

    /**
     * @param iterable<\SplFileInfo> $finder
     * @return string[]
     */
    private function getOrderedRelativePaths(iterable $finder, string $baseDir): array
    {
        $paths = [];
        $baseDir = \str_replace('\\', '/', \strtolower(\realpath($baseDir)));
        foreach ($finder as $file) {
            $realPath = $file->getRealPath();
            if (!$realPath) {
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
        return $paths;
    }

    function testFiles(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->getRelativePaths($symfonyFinder, $this->fixtureDir),
            $this->getRelativePaths($winFinder, $this->fixtureDir)
        );
    }

    function testDirectories(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->directories()->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->directories()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->getRelativePaths($symfonyFinder, $this->fixtureDir),
            $this->getRelativePaths($winFinder, $this->fixtureDir)
        );
    }

    function testDefaultIgnoreDotFilesAndVCS(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir);

        $this->assertSame(
            $this->getRelativePaths($symfonyFinder, $this->fixtureDir),
            $this->getRelativePaths($winFinder, $this->fixtureDir)
        );
    }

    function testIgnoreDotFiles(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->ignoreVCS(false);

        $this->assertSame(
            $this->getRelativePaths($symfonyFinder, $this->fixtureDir),
            $this->getRelativePaths($winFinder, $this->fixtureDir)
        );
    }

    function testIgnoreVCS(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->ignoreDotFiles(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->ignoreDotFiles(false);

        $this->assertSame(
            $this->getRelativePaths($symfonyFinder, $this->fixtureDir),
            $this->getRelativePaths($winFinder, $this->fixtureDir)
        );
    }

    function testNameLiteral(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->name('file1.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->name('file1.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->getRelativePaths($symfonyFinder, $this->fixtureDir),
            $this->getRelativePaths($winFinder, $this->fixtureDir)
        );
    }

    function testNameRegex(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->name('/\.txt$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->nameRegex('/\.txt$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->getRelativePaths($symfonyFinder, $this->fixtureDir),
            $this->getRelativePaths($winFinder, $this->fixtureDir)
        );
    }

    function testNotNameRegex(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->notName('/\.log$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->notNameRegex('/\.log$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->getRelativePaths($symfonyFinder, $this->fixtureDir),
            $this->getRelativePaths($winFinder, $this->fixtureDir)
        );
    }

    function testPathLiteral(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->path('dir1')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->path('dir1')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->getRelativePaths($symfonyFinder, $this->fixtureDir),
            $this->getRelativePaths($winFinder, $this->fixtureDir)
        );
    }

    function testPathRegex(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->path('#sub1#')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->pathRegex('#sub1#')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->getRelativePaths($symfonyFinder, $this->fixtureDir),
            $this->getRelativePaths($winFinder, $this->fixtureDir)
        );
    }

    function testNotPathRegex(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->notPath('#dir2#')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->notPathRegex('#dir2#')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->getRelativePaths($symfonyFinder, $this->fixtureDir),
            $this->getRelativePaths($winFinder, $this->fixtureDir)
        );
    }

    function testSortByName(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName();

        $winFinder = new WinDirFinder();
        $winFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName();

        $this->assertSame(
            $this->getOrderedRelativePaths($symfonyFinder, $this->flatFixtureDir),
            $this->getOrderedRelativePaths($winFinder, $this->flatFixtureDir)
        );
    }

    function testReverseSorting(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName()->reverseSorting();

        $winFinder = new WinDirFinder();
        $winFinder->in($this->flatFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false)->sortByName()->reverseSorting();

        $this->assertSame(
            $this->getOrderedRelativePaths($symfonyFinder, $this->flatFixtureDir),
            $this->getOrderedRelativePaths($winFinder, $this->flatFixtureDir)
        );
    }
}