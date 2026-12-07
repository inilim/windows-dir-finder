<?php
declare(strict_types=1);
namespace Inilim\Test;

use Inilim\WinDirFinder\WinDirFinder;
use Symfony\Component\Finder\Finder;

/**
 * Тесты, портированные из Symfony Finder (Tests/FinderTest.php).
 *
 * Фикстуры переносятся физически в tests/sf_fixtures/ из .sandbox/donors/symfony-finder/Tests/Fixtures.
 *
 * @internal
 */
final class SymfonyPortedTest extends BaseWinDirFinderTestCase
{
    private string $sfFixturesDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sfFixturesDir = __DIR__ . '/sf_fixtures';
    }

    // =====================================================================
    // PORTED TESTS FROM SYMFONY FINDER
    // =====================================================================

    function testSfFiles(): void
    {
        $sf = new Finder();
        $sf->in($this->sfFixturesDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->sfFixturesDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->sfFixturesDir, true),
            $this->collectRelativePaths($wf, $this->sfFixturesDir, true)
        );
    }

    function testSfNameRegex(): void
    {
        $sf = new Finder();
        $sf->in($this->sfFixturesDir)->files()->name('/\.php$/i')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->sfFixturesDir)->files()->nameRegex('/\.php$/i')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->sfFixturesDir, true),
            $this->collectRelativePaths($wf, $this->sfFixturesDir, true)
        );
    }

    function testSfNameWithArrayParam(): void
    {
        $sf = new Finder();
        $sf->in($this->sfFixturesDir)->files()->name(['/test\.php$/', '/test\.py$/'])->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->sfFixturesDir)->files()->nameRegex(['/test\.php$/', '/test\.py$/'])->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->sfFixturesDir, true),
            $this->collectRelativePaths($wf, $this->sfFixturesDir, true)
        );
    }

    function testSfNotName(): void
    {
        $sf = new Finder();
        $sf->in($this->sfFixturesDir)->files()->notName('/\.php$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->sfFixturesDir)->files()->notNameRegex('/\.php$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->sfFixturesDir, true),
            $this->collectRelativePaths($wf, $this->sfFixturesDir, true)
        );
    }

    function testSfIgnoreVCS(): void
    {
        $sf = new Finder();
        $sf->in($this->sfFixturesDir)->ignoreVCS(true)->ignoreDotFiles(false);

        $wf = new WinDirFinder();
        $wf->in($this->sfFixturesDir)->ignoreVCS(true)->ignoreDotFiles(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->sfFixturesDir, true),
            $this->collectRelativePaths($wf, $this->sfFixturesDir, true)
        );
    }

    function testSfIgnoreDotFiles(): void
    {
        $sf = new Finder();
        $sf->in($this->sfFixturesDir)->ignoreDotFiles(true)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->sfFixturesDir)->ignoreDotFiles(true)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->sfFixturesDir, true),
            $this->collectRelativePaths($wf, $this->sfFixturesDir, true)
        );
    }

    function testSfSortByName(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->sfFixturesDir)->sortByName()->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();
        $names = [];
        foreach ($array as $f) {
            $names[] = $f->output_filename;
        }
        for ($i = 1, $count = \count($names); $i < $count; $i++) {
            $this->assertLessThanOrEqual(0, \strcasecmp($names[$i - 1], $names[$i]));
        }
    }

    function testSfSortByModifiedTime(): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->sfFixturesDir, \FilesystemIterator::SKIP_DOTS)
        );
        $baseTime = \time() - 3600;
        $index = 0;
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                \touch($file->getPathname(), $baseTime + $index * 120);
                $index++;
            }
        }

        $sf = new Finder();
        $sf->in($this->sfFixturesDir)->files()->sortByModifiedTime()->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->sfFixturesDir)->files()->sortByModifiedTime()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->sfFixturesDir, false),
            $this->collectRelativePaths($wf, $this->sfFixturesDir, false)
        );
    }

    function testSfReverseSorting(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->sfFixturesDir)->files()->sortByName()->reverseSorting()->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();
        $names = [];
        foreach ($array as $f) {
            $names[] = $f->output_filename;
        }
        for ($i = 1, $count = \count($names); $i < $count; $i++) {
            $this->assertGreaterThanOrEqual(0, \strcasecmp($names[$i - 1], $names[$i]));
        }
    }

    function testSfSortByNameNatural(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->sfFixturesDir)->files()->sortByName(true)->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();
        $names = [];
        foreach ($array as $f) {
            $names[] = $f->output_filename;
        }
        for ($i = 1, $count = \count($names); $i < $count; $i++) {
            $this->assertLessThanOrEqual(0, \strnatcasecmp($names[$i - 1], $names[$i]));
        }
    }

    function testSfSortCustom(): void
    {
        $sort = static function (\SplFileInfo $a, \SplFileInfo $b): int {
            return \strcasecmp($a->getFilename(), $b->getFilename());
        };

        $sf = new Finder();
        $sf->in($this->sfFixturesDir)->files()->sort($sort)->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->sfFixturesDir)->files()->sort($sort)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->sfFixturesDir, false),
            $this->collectRelativePaths($wf, $this->sfFixturesDir, false)
        );
    }

    function testSfPath(): void
    {
        $sf = new Finder();
        $sf->in($this->sfFixturesDir)->path('/foo/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->sfFixturesDir)->pathRegex('/foo/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->sfFixturesDir, true),
            $this->collectRelativePaths($wf, $this->sfFixturesDir, true)
        );
    }

    function testSfMultipleLocations(): void
    {
        $dir1 = $this->sfFixturesDir . '/A';
        $dir2 = $this->sfFixturesDir . '/copy';

        $sf = new Finder();
        $sf->in([$dir1, $dir2])->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in([$dir1, $dir2])->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectMultiRelativePaths($sf, [$dir1, $dir2], true),
            $this->collectMultiRelativePaths($wf, [$dir1, $dir2], true)
        );
    }
}