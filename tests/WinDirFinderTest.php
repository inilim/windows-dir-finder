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
        
        $this->fixtureDir     = __DIR__ . '/fixtures';
        $this->flatFixtureDir = __DIR__ . '/flat_fixtures';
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