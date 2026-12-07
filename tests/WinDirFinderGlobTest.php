<?php

declare(strict_types=1);

namespace Inilim\Test;

use Inilim\WinDirFinder\WinDirFinder;
use Symfony\Component\Finder\Finder;

/**
 * @internal
 */
final class WinDirFinderGlobTest extends BaseWinDirFinderTestCase
{
    function testNameGlobStar(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameGlob('*.php')->ignoreDotFiles(false)->ignoreVCS(false);

        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->name('/\.php$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testNameGlobQuestionMark(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameGlob('file?plus.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $paths = $this->collectRelativePaths($wf, $this->comboFixtureDir, true);
        $this->assertSame(['file+plus.txt'], $paths);
    }

    function testNameGlobCharacterSet(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameGlob('[a-c]*')->ignoreDotFiles(false)->ignoreVCS(false);

        $paths = $this->collectRelativePaths($wf, $this->comboFixtureDir, true);
        $this->assertSame(['backup~.txt', 'bootstrap.php', 'config/app.json', 'docs/changelog.md'], $paths);
    }

    function testNameGlobNegatedCharacterSet(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameGlob('[!b]*.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $paths = $this->collectRelativePaths($wf, $this->comboFixtureDir, true);
        $this->assertSame(['(copy).txt', '[backup].txt', 'file+plus.txt', 'file@at.txt'], $paths);
    }

    function testNotNameGlob(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notNameGlob('*.md')->ignoreDotFiles(false)->ignoreVCS(false);

        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->notName('/\.md$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testPathGlob(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->pathGlob('*/src/*')->ignoreDotFiles(false)->ignoreVCS(false);

        $paths = $this->collectRelativePaths($wf, $this->comboFixtureDir, true);
        $this->assertSame(['src/controller.php', 'src/model.php', 'src/view.php'], $paths);
    }

    function testPathGlobStar(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->pathGlob('*config*')->ignoreDotFiles(false)->ignoreVCS(false);

        $paths = $this->collectRelativePaths($wf, $this->comboFixtureDir, true);
        $this->assertSame(['config/app.json', 'config/db.json'], $paths);
    }

    function testNotPathGlob(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notPathGlob('*/docs/*')->ignoreDotFiles(false)->ignoreVCS(false);

        $paths = $this->collectRelativePaths($wf, $this->comboFixtureDir, true);

        $this->assertNotContains('docs/changelog.md', $paths);
        $this->assertNotContains('docs/readme.md', $paths);
        $this->assertContains('src/controller.php', $paths);
    }

    function testNameGlobAndPathGlobCombined(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()
            ->nameGlob('*.php')
            ->pathGlob('*/src/*')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $paths = $this->collectRelativePaths($wf, $this->comboFixtureDir, true);
        $this->assertSame(['src/controller.php', 'src/model.php', 'src/view.php'], $paths);
    }

    function testNameGlobOrNameRegex(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()
            ->nameGlob('*.json')
            ->nameRegex('/Spec/')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $paths = $this->collectRelativePaths($wf, $this->comboFixtureDir, true);
        $this->assertSame([
            'config/app.json',
            'config/db.json',
            'tests/controllerspec.php',
            'tests/modelspec.php',
        ], $paths);
    }

    function testNameGlobOrNameLiteral(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()
            ->nameGlob('*.md')
            ->nameContains('bootstrap')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $paths = $this->collectRelativePaths($wf, $this->comboFixtureDir, true);
        $this->assertSame([
            'bootstrap.php',
            'docs/changelog.md',
            'docs/readme.md',
            'readme.md',
        ], $paths);
    }

    function testNotNameGlobOrNotNameRegex(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()
            ->notNameGlob('*.php')
            ->notNameRegex('/\.json$/')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $paths = $this->collectRelativePaths($wf, $this->comboFixtureDir, true);

        foreach ($paths as $path) {
            $this->assertStringNotContainsString('.php', $path);
            $this->assertStringNotContainsString('.json', $path);
        }
        $this->assertContains('readme.md', $paths);
        $this->assertContains('(copy).txt', $paths);
    }
}