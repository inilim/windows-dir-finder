<?php

declare(strict_types=1);

namespace Inilim\Test;

use Inilim\WinDirFinder\Output;
use Inilim\WinDirFinder\WinDirFinder;
use Symfony\Component\Finder\Finder;

final class WinDirFinderTest extends BaseWinDirFinderTestCase
{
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
        $symfonyFinder->in($this->fixtureDir)->name('/file1\.txt/')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->nameContains('file1.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    function testNameArray(): void
    {
        $names = ['/file1\.txt/', '/deep\.txt/'];

        $symfonyFinder = new Finder();
        $symfonyFinder->in($this->fixtureDir)->name($names)->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->nameContains(['file1.txt', 'deep.txt'])->ignoreDotFiles(false)->ignoreVCS(false);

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
        $symfonyFinder->in($this->fixtureDir)->notName('/file2\.log/')->ignoreDotFiles(false)->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder->in($this->fixtureDir)->notNameContains('file2.log')->ignoreDotFiles(false)->ignoreVCS(false);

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
        $winFinder->in($this->fixtureDir)->pathContains('dir1')->ignoreDotFiles(false)->ignoreVCS(false);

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
        $winFinder->in($this->fixtureDir)->pathContains($paths)->ignoreDotFiles(false)->ignoreVCS(false);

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
        $winFinder->in($this->fixtureDir)->notPathContains('dir2')->ignoreDotFiles(false)->ignoreVCS(false);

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
     * nameContains() и nameRegex() образуют единую группу включения (OR).
     */
    function testNameAndNameRegexCombined(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder
            ->in($this->fixtureDir)
            ->files()
            ->name('/file1\.txt/')
            ->name('/\.log$/')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder
            ->in($this->fixtureDir)
            ->files()
            ->nameContains('file1.txt')
            ->nameRegex('/\.log$/')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    /**
     * pathContains() и pathRegex() образуют единую группу включения (OR).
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
            ->pathContains('dir1')
            ->pathRegex('#dir2#')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    /**
     * notNameContains() и notNameRegex() образуют единую группу исключения (OR).
     */
    function testNotNameAndNotNameRegexCombined(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder
            ->in($this->fixtureDir)
            ->files()
            ->notName('/file1\.txt/')
            ->notName('/\.log$/')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder
            ->in($this->fixtureDir)
            ->files()
            ->notNameContains('file1.txt')
            ->notNameRegex('/\.log$/')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    /**
     * notPathContains() и notPathRegex() образуют единую группу исключения (OR).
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
            ->notPathContains('dir1')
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
     * notNameContains() + notNameRegex() как группа исключения (OR). Между группами - AND.
     */
    function testNameGroupAndNotNameGroupCombined(): void
    {
        $symfonyFinder = new Finder();
        $symfonyFinder
            ->in($this->fixtureDir)
            ->files()
            ->name('/\.txt$/')
            ->name('/\.log$/')
            ->notName('/deep\.txt/')
            ->notName('/old_/')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $winFinder = new WinDirFinder();
        $winFinder
            ->in($this->fixtureDir)
            ->files()
            ->nameRegex('/\.txt$/')
            ->nameRegex('/\.log$/')
            ->notNameContains('deep.txt')
            ->notNameRegex('/old_/')
            ->ignoreDotFiles(false)
            ->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($symfonyFinder, $this->fixtureDir, true),
            $this->collectRelativePaths($winFinder, $this->fixtureDir, true)
        );
    }

    /**
     * pathContains() + pathRegex() как группа включения (OR) +
     * notPathContains() + notPathRegex() как группа исключения (OR). Между группами - AND.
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
            ->pathContains('dir1')
            ->pathRegex('#dir2#')
            ->notPathContains('sub1')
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

        $this->assertNotContains('.env', $wfPaths);
        $this->assertNotContains('.htaccess', $wfPaths);
    }

    // =====================================================================
    // COMBO FIXTURE — NAME FILTERS (SF comparison with regex adjustment)
    // =====================================================================

    function testComboNamePhp(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('/\.php/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameContains('.php')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboNameJson(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('/\.json/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameContains('.json')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboNameMd(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('/\.md/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameContains('.md')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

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
        $sf->in($this->comboFixtureDir)->files()->notName('/\.php/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notNameContains('.php')->ignoreDotFiles(false)->ignoreVCS(false);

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
        $wf->in($this->comboFixtureDir)->files()->pathContains('src')->ignoreDotFiles(false)->ignoreVCS(false);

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
        $wf->in($this->comboFixtureDir)->files()->pathContains('config')->ignoreDotFiles(false)->ignoreVCS(false);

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
        $wf->in($this->comboFixtureDir)->files()->pathContains('docs')->ignoreDotFiles(false)->ignoreVCS(false);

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
        $wf->in($this->comboFixtureDir)->files()->notPathContains('vendor')->ignoreDotFiles(false)->ignoreVCS(false);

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

    function testComboNamePhpAndPathSrc(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('/\.php/')->path('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameContains('.php')->pathContains('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboNamePhpAndNotPathVendor(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('/\.php/')->notPath('vendor')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameContains('.php')->notPathContains('vendor')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboNotNamePhpAndPathSrc(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->notName('/View/')->path('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notNameContains('View')->pathContains('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboAllNameFilters(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()
            ->name('/\.php/')
            ->name('/Spec/')
            ->notName('/View/')
            ->notName('/Controller/')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()
            ->nameContains('.php')
            ->nameRegex('/Spec/')
            ->notNameContains('View')
            ->notNameRegex('/Controller/')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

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
            ->pathContains('src')
            ->pathRegex('#config#')
            ->notPathContains('vendor')
            ->notPathRegex('#docs#')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboAllFilters(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()
            ->name('/\.php/')
            ->name('/\.json/')
            ->notName('/bootstrap/')
            ->notName('/\.env/')
            ->path('src')
            ->path('#config#')
            ->notPath('vendor')
            ->notPath('#Tests#')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()
            ->nameContains('.php')
            ->nameContains('.json')
            ->notNameContains('bootstrap')
            ->notNameRegex('/\.env/')
            ->pathContains('src')
            ->pathRegex('#config#')
            ->notPathContains('vendor')
            ->notPathRegex('#Tests#')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboIgnoreDotFilesWithFilters(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('/\.php/')->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameContains('.php')->ignoreVCS(false);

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

    function testComboEmptyResult(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('/nonexistent_xyz_123/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameContains('nonexistent_xyz_123')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame([], $this->collectRelativePaths($sf, $this->comboFixtureDir, true));
        $this->assertSame([], $this->collectRelativePaths($wf, $this->comboFixtureDir, true));
        $this->assertSame(0, $wf->count());
    }

    // =====================================================================
    // COMBO FIXTURE — MULTIPLE PATTERNS (OR logic)
    // =====================================================================

    function testComboNameMultiplePatterns(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name(['/\.php/', '/\.json/'])->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameContains(['.php', '.json'])->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testComboNotNameMultiplePatterns(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->notName(['/\.php/', '/\.json/'])->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notNameContains(['.php', '.json'])->ignoreDotFiles(false)->ignoreVCS(false);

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
        $wf->in($this->comboFixtureDir)->files()->pathContains(['src', 'config'])->ignoreDotFiles(false)->ignoreVCS(false);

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
        $wf->in($this->comboFixtureDir)->files()->notPathContains(['vendor', 'docs'])->ignoreDotFiles(false)->ignoreVCS(false);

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
            ->name('/\.php/')
            ->name('/\.json/')
            ->notName('/bootstrap/')
            ->path('src')
            ->path('#config#')
            ->notPath('vendor')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)
            ->nameContains('.php')
            ->nameContains('.json')
            ->notNameContains('bootstrap')
            ->pathContains('src')
            ->pathRegex('#config#')
            ->notPathContains('vendor')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    // =====================================================================
    // COMBO FIXTURE — SORT VERIFICATION (WF-only, no SF comparison)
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
        $wf->in($this->deepFixtureDir)->files()->pathContains('level3')->ignoreDotFiles(false)->ignoreVCS(false);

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
        $wf->in($this->deepFixtureDir)->files()->notPathContains('level2')->ignoreDotFiles(false)->ignoreVCS(false);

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

    function testMultipleInWithFilters(): void
    {
        $dirs = [$this->fixtureDir, $this->comboFixtureDir];

        $sf = new Finder();
        $sf->in($dirs)->files()->name('/\.txt/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($dirs)->files()->nameContains('.txt')->ignoreDotFiles(false)->ignoreVCS(false);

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

    function testSpecialCharFiles(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $sfPaths = $this->collectRelativePaths($sf, $this->comboFixtureDir, true);
        $wfPaths = $this->collectRelativePaths($wf, $this->comboFixtureDir, true);

        $this->assertSame($sfPaths, $wfPaths);
        $this->assertContains('(copy).txt', $wfPaths);
        $this->assertContains('[backup].txt', $wfPaths);
        $this->assertContains('file+plus.txt', $wfPaths);
        $this->assertContains('file@at.txt', $wfPaths);
        $this->assertContains('backup~.txt', $wfPaths);
    }

    function testNameWithSpecialChars(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('/\+/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameContains('+')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );

        $sf2 = new Finder();
        $sf2->in($this->comboFixtureDir)->files()->name('/@/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf2 = new WinDirFinder();
        $wf2->in($this->comboFixtureDir)->files()->nameContains('@')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf2, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf2, $this->comboFixtureDir, true)
        );

        $sf3 = new Finder();
        $sf3->in($this->comboFixtureDir)->files()->name('/~/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf3 = new WinDirFinder();
        $wf3->in($this->comboFixtureDir)->files()->nameContains('~')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf3, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf3, $this->comboFixtureDir, true)
        );

        $sf4 = new Finder();
        $sf4->in($this->comboFixtureDir)->files()->name('/copy/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf4 = new WinDirFinder();
        $wf4->in($this->comboFixtureDir)->files()->nameContains('copy')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf4, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf4, $this->comboFixtureDir, true)
        );
    }

    // =====================================================================
    // UNICODE FIXTURE TESTS (WF-only)
    // =====================================================================

    function testUnicodeFilesAreFound(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->unicodeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();

        $this->assertCount(6, $array);

        foreach ($array as $entry) {
            $this->assertInstanceOf(\SplFileInfo::class, $entry);
            $this->assertFalse($entry->output_is_dir);
            $this->assertNotNull($entry->output_size);
            $this->assertInstanceOf(\DateTimeImmutable::class, $entry->output_modified_at);
        }
    }

    function testUnicodeNameFilter(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->unicodeFixtureDir)->files()->nameContains('.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();

        $this->assertCount(3, $array);

        foreach ($array as $entry) {
            $this->assertStringContainsString('.txt', $entry->output_filename);
        }
    }

    function testUnicodeNameJsonFilter(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->unicodeFixtureDir)->files()->nameContains('.json')->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();

        $this->assertCount(1, $array);
        $this->assertStringContainsString('.json', $array[0]->output_filename);
    }

    function testUnicodeNamePhpFilter(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->unicodeFixtureDir)->files()->nameContains('.php')->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();

        $this->assertCount(1, $array);
        $this->assertStringContainsString('.php', $array[0]->output_filename);
    }

    function testUnicodeNameMdFilter(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->unicodeFixtureDir)->files()->nameContains('.md')->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();

        $this->assertCount(1, $array);
        $this->assertStringContainsString('.md', $array[0]->output_filename);
    }

    function testUnicodeNotNameFilter(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->unicodeFixtureDir)->files()->notNameContains('.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();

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

    // =====================================================================
    // ADDITIONAL DIRECTORIES TESTS
    // =====================================================================

    function testDirectoriesWithNameFilter(): void
    {
        $sf = new Finder();
        $sf->in($this->fixtureDir)->directories()->name('/dir/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->directories()->nameRegex('/dir/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->fixtureDir, true),
            $this->collectRelativePaths($wf, $this->fixtureDir, true)
        );
    }

    function testDirectoriesWithPathFilter(): void
    {
        $sf = new Finder();
        $sf->in($this->fixtureDir)->directories()->path('/dir1/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->directories()->pathRegex('/dir1/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->fixtureDir, true),
            $this->collectRelativePaths($wf, $this->fixtureDir, true)
        );
    }

    function testDirectoriesWithNotPathFilter(): void
    {
        $sf = new Finder();
        $sf->in($this->fixtureDir)->directories()->notPath('/dir2/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->directories()->notPathRegex('/dir2/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->fixtureDir, true),
            $this->collectRelativePaths($wf, $this->fixtureDir, true)
        );
    }

    function testDirectoriesIgnoreDotFiles(): void
    {
        $sf = new Finder();
        $sf->in($this->fixtureDir)->directories()->ignoreDotFiles(true)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->directories()->ignoreDotFiles(true)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->fixtureDir, true),
            $this->collectRelativePaths($wf, $this->fixtureDir, true)
        );
    }

    function testDirectoriesIgnoreVCS(): void
    {
        $sf = new Finder();
        $sf->in($this->fixtureDir)->directories()->ignoreDotFiles(false)->ignoreVCS(true);

        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->directories()->ignoreDotFiles(false)->ignoreVCS(true);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->fixtureDir, true),
            $this->collectRelativePaths($wf, $this->fixtureDir, true)
        );
    }

    function testDirectoriesSortByName(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->directories()->sortByName()->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();
        $names = [];
        foreach ($array as $f) {
            $names[] = $f->output_filename;
        }
        for ($i = 1, $count = \count($names); $i < $count; $i++) {
            $this->assertLessThanOrEqual(0, \strcasecmp($names[$i - 1], $names[$i]));
        }
    }

    function testDirectoriesMultipleIn(): void
    {
        $dir1 = $this->fixtureDir . '/dir1';
        $dir2 = $this->fixtureDir . '/dir2';

        $sf = new Finder();
        $sf->in([$dir1, $dir2])->directories()->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in([$dir1, $dir2])->directories()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectMultiRelativePaths($sf, [$dir1, $dir2], true),
            $this->collectMultiRelativePaths($wf, [$dir1, $dir2], true)
        );
    }

    function testDirectoriesNameGlob(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->directories()->nameGlob('*sub*')->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();
        foreach ($array as $f) {
            $this->assertTrue($f->output_is_dir);
            $this->assertStringContainsStringIgnoringCase('sub', $f->output_filename);
        }
    }

    function testDirectoriesNotNameRegex(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->directories()->notNameRegex('/^dir/')->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();
        foreach ($array as $f) {
            $this->assertTrue($f->output_is_dir);
            $this->assertMatchesRegularExpression('/^(?!dir)/i', $f->output_filename);
        }
    }

    function testDirectoriesPathGlob(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->directories()->pathGlob('*/dir1/*')->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();
        foreach ($array as $f) {
            $this->assertTrue($f->output_is_dir);
        }
    }

    function testDirectoriesNotPathRegex(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->directories()->notPathRegex('/deep_nested/')->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();
        foreach ($array as $f) {
            $this->assertTrue($f->output_is_dir);
            $this->assertStringNotContainsString('deep_nested', \str_replace('\\', '/', $f->output_pathname));
        }
    }

    function testDirectoriesSortByModifiedTime(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->directories()->sortByModifiedTime()->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();
        for ($i = 1, $count = \count($array); $i < $count; $i++) {
            $prev = $array[$i - 1]->output_modified_at->getTimestamp();
            $curr = $array[$i]->output_modified_at->getTimestamp();
            $this->assertLessThanOrEqual($curr, $prev);
        }
    }

    function testDirectoriesReverseSorting(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->directories()->sortByName()->reverseSorting()->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();
        $names = [];
        foreach ($array as $f) {
            $names[] = $f->output_filename;
        }
        for ($i = 1, $count = \count($names); $i < $count; $i++) {
            $this->assertGreaterThanOrEqual(0, \strcasecmp($names[$i - 1], $names[$i]));
        }
    }

    function testDirectoriesCountAndToArray(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->directories()->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();
        $this->assertCount($wf->count(), $array);

        foreach ($array as $item) {
            $this->assertTrue($item->output_is_dir);
        }
    }
}