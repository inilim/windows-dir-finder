<?php

declare(strict_types=1);

namespace Inilim\Test;

use Inilim\WinDirFinder\WinDirFinder;
use Symfony\Component\Finder\Finder;

/**
 * @internal
 */
final class WinDirFinderDepthTest extends BaseWinDirFinderTestCase
{

    function testDepth0FilesOnDeep(): void
    {
        $sf = new Finder();
        $sf->in($this->deepFixtureDir)->files()->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->files()->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->deepFixtureDir, true),
            $this->collectRelativePaths($wf, $this->deepFixtureDir, true)
        );
    }

    function testDepth0DirsOnDeep(): void
    {
        $sf = new Finder();
        $sf->in($this->deepFixtureDir)->directories()->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->directories()->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->deepFixtureDir, true),
            $this->collectRelativePaths($wf, $this->deepFixtureDir, true)
        );
    }

    function testDepth1FilesOnDeep(): void
    {
        $sf = new Finder();
        $sf->in($this->deepFixtureDir)->files()->depth(1)->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->files()->depth(1)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->deepFixtureDir, true),
            $this->collectRelativePaths($wf, $this->deepFixtureDir, true)
        );
    }

    function testDepth2FilesOnDeep(): void
    {
        $sf = new Finder();
        $sf->in($this->deepFixtureDir)->files()->depth(2)->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->files()->depth(2)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->deepFixtureDir, true),
            $this->collectRelativePaths($wf, $this->deepFixtureDir, true)
        );
    }

    function testDepth3FilesOnDeep(): void
    {
        $sf = new Finder();
        $sf->in($this->deepFixtureDir)->files()->depth(3)->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->files()->depth(3)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->deepFixtureDir, true),
            $this->collectRelativePaths($wf, $this->deepFixtureDir, true)
        );
    }

    function testDepth4FilesOnDeep(): void
    {
        $sf = new Finder();
        $sf->in($this->deepFixtureDir)->files()->depth(4)->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->files()->depth(4)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->deepFixtureDir, true),
            $this->collectRelativePaths($wf, $this->deepFixtureDir, true)
        );
    }

    function testDepthMultiple0And2FilesOnDeep(): void
    {
        $sf = new Finder();
        $sf->in($this->deepFixtureDir)->files()->depth([0, 2])->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->files()->depth([0, 2])->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->deepFixtureDir, true),
            $this->collectRelativePaths($wf, $this->deepFixtureDir, true)
        );
    }

    function testDepthMultiple1And3DirsOnDeep(): void
    {
        $sf = new Finder();
        $sf->in($this->deepFixtureDir)->directories()->depth([1, 3])->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->directories()->depth([1, 3])->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->deepFixtureDir, true),
            $this->collectRelativePaths($wf, $this->deepFixtureDir, true)
        );
    }

    function testDepth0FilesAndDirsOnDeep(): void
    {
        $sf = new Finder();
        $sf->in($this->deepFixtureDir)->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->deepFixtureDir, true),
            $this->collectRelativePaths($wf, $this->deepFixtureDir, true)
        );
    }

    function testDepth0FilesOnCombo(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testDepth1FilesOnCombo(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->depth(1)->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->depth(1)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testDepth0DirsOnCombo(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->directories()->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->directories()->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testDepth0WithNameFilterOnCombo(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->depth(0)->name('/\.php/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->depth(0)->name('.php')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testDepth1WithNameFilterOnCombo(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->depth(1)->name('/\.json/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->depth(1)->name('.json')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testDepth0WithNotNameFilterOnCombo(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->depth(0)->notName('/bootstrap/')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->depth(0)->notName('bootstrap')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testDepth1WithPathFilterOnCombo(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->depth(1)->path('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->depth(1)->path('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testDepthMultipleWithFiltersOnCombo(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()
            ->depth([0, 1])
            ->name('/\.php/')
            ->notPath('vendor')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()
            ->depth([0, 1])
            ->name('.php')
            ->notPath('vendor')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testDepth0WithIgnoreDotFilesOnCombo(): void
    {
        $sf = new Finder();
        $sf->in($this->comboFixtureDir)->files()->depth(0)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->depth(0)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->comboFixtureDir, true),
            $this->collectRelativePaths($wf, $this->comboFixtureDir, true)
        );
    }

    function testDepthNonexistentReturnsEmpty(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->files()->depth(99)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame([], $this->collectRelativePaths($wf, $this->deepFixtureDir, true));
        $this->assertSame(0, $wf->count());
    }

    // =====================================================================
    // DEPTH — COUNT / ARRAY
    // =====================================================================

    /**
     * count() учитывает depth-фильтр.
     */
    function testDepthCountRespectsFilter(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->files()->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            \count($wf->toArray()),
            $wf->count()
        );
    }

    /**
     * toArray() учитывает depth-фильтр.
     */
    function testDepthToArrayRespectsFilter(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->files()->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $array = $wf->toArray();
        $this->assertNotEmpty($array);
        $this->assertCount($wf->count(), $array);

        foreach ($array as $item) {
            $this->assertInstanceOf(\SplFileInfo::class, $item);
            $this->assertFalse($item->output_is_dir);
        }
    }

    // =====================================================================
    // DEPTH — SORT
    // =====================================================================

    /**
     * depth(0) + sortByName() на combo.
     */
    function testDepth0WithSortByName(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->depth(0)->sortByName()->ignoreDotFiles(false)->ignoreVCS(false);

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

    // =====================================================================
    // DEPTH — EXCEPTIONS
    // =====================================================================

    /**
     * Отрицательная глубина бросает InvalidArgumentException.
     */
    function testDepthNegativeThrows(): void
    {
        $wf = new WinDirFinder();
        $this->expectException(\InvalidArgumentException::class);
        $wf->depth(-1);
    }

    /**
     * Отрицательная глубина в массиве бросает InvalidArgumentException.
     */
    function testDepthNegativeInArrayThrows(): void
    {
        $wf = new WinDirFinder();
        $this->expectException(\InvalidArgumentException::class);
        $wf->depth([0, -5, 2]);
    }

    // =====================================================================
    // DEPTH — FIXTURES (flat)
    // =====================================================================

    /**
     * depth(0) на flat_fixtures: все файлы (нет поддиректорий).
     */
    function testDepth0OnFlatFixtures(): void
    {
        $sf = new Finder();
        $sf->in($this->flatFixtureDir)->files()->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($this->flatFixtureDir)->files()->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->flatFixtureDir, true),
            $this->collectRelativePaths($wf, $this->flatFixtureDir, true)
        );
    }

    /**
     * depth(1) на flat_fixtures: пустой результат (нет поддиректорий).
     */
    function testDepth1OnFlatFixturesReturnsEmpty(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->flatFixtureDir)->files()->depth(1)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame([], $this->collectRelativePaths($wf, $this->flatFixtureDir, true));
        $this->assertSame(0, $wf->count());
    }

    // =====================================================================
    // DEPTH — MULTIPLE IN
    // =====================================================================

    /**
     * depth(0) с несколькими in() директориями.
     */
    function testDepth0MultipleIn(): void
    {
        $dirs = [$this->flatFixtureDir, $this->sizeFixtureDir];

        $sf = new Finder();
        $sf->in($dirs)->files()->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $wf = new WinDirFinder();
        $wf->in($dirs)->files()->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectMultiRelativePaths($sf, $dirs, true),
            $this->collectMultiRelativePaths($wf, $dirs, true)
        );
    }

    // =====================================================================
    // DEPTH — DUPLICATE DEPTH VALUES
    // =====================================================================

    /**
     * Дублирующиеся значения depth дедуплицируются.
     */
    function testDepthDuplicateValuesAreDeduped(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->files()->depth([0, 0, 1, 1, 2])->ignoreDotFiles(false)->ignoreVCS(false);

        $sf = new Finder();
        $sf->in($this->deepFixtureDir)->files()->depth([0, 1, 2])->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->deepFixtureDir, true),
            $this->collectRelativePaths($wf, $this->deepFixtureDir, true)
        );
    }

    // =====================================================================
    // DEPTH — CHAINING
    // =====================================================================

    /**
     * depth() можно вызывать несколько раз (значения накапливаются).
     */
    function testDepthChainingAccumulates(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->files()->depth(0)->depth(2)->ignoreDotFiles(false)->ignoreVCS(false);

        $sf = new Finder();
        $sf->in($this->deepFixtureDir)->files()->depth([0, 2])->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertSame(
            $this->collectRelativePaths($sf, $this->deepFixtureDir, true),
            $this->collectRelativePaths($wf, $this->deepFixtureDir, true)
        );
    }
}