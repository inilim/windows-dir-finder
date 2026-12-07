<?php

declare(strict_types=1);

namespace Inilim\Test;

use Inilim\WinDirFinder\WinDirFinder;

/**
 * @internal
 */
final class WinDirFinderHasResultsTest extends BaseWinDirFinderTestCase
{
    // =====================================================================
    // BASIC HAS RESULTS TESTS
    // =====================================================================

    /**
     * hasResults() возвращает true, когда файлы существуют.
     */
    function testHasResultsReturnsTrueWhenFilesExist(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertTrue($wf->hasResults());
    }

    /**
     * hasResults() возвращает false, когда ни один файл не подходит.
     */
    function testHasResultsReturnsFalseWhenNoFilesMatch(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->files()->name('nonexistent_file_xyz_12345')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertFalse($wf->hasResults());
    }

    /**
     * hasResults() возвращает true, когда директории существуют.
     */
    function testHasResultsReturnsTrueWhenDirsExist(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->directories()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertTrue($wf->hasResults());
    }

    /**
     * hasResults() возвращает false, когда ни одна директория не подходит.
     */
    function testHasResultsReturnsFalseWhenNoDirsMatch(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->directories()->name('nonexistent_dir_xyz')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertFalse($wf->hasResults());
    }

    /**
     * hasResults() возвращает true в режиме FILES_AND_DIRS.
     */
    function testHasResultsFilesAndDirsMode(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->fixtureDir)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertTrue($wf->hasResults());
    }

    // =====================================================================
    // HAS RESULTS WITH NAME FILTERS
    // =====================================================================

    /**
     * hasResults() с фильтром по имени (подстрока).
     */
    function testHasResultsWithNameFilter(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name('.php')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertTrue($wf->hasResults());
    }

    /**
     * hasResults() с фильтром по имени, который ничего не находит.
     */
    function testHasResultsWithNameFilterNoMatch(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->name('nonexistent_xyz')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertFalse($wf->hasResults());
    }

    /**
     * hasResults() с regex-фильтром по имени.
     */
    function testHasResultsWithNameRegex(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameRegex('/\.json$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertTrue($wf->hasResults());
    }

    /**
     * hasResults() с regex-фильтром по имени, который ничего не находит.
     */
    function testHasResultsWithNameRegexNoMatch(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameRegex('/\.xyz$/')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertFalse($wf->hasResults());
    }

    /**
     * hasResults() с glob-фильтром по имени.
     */
    function testHasResultsWithNameGlob(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->nameGlob('*.md')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertTrue($wf->hasResults());
    }

    /**
     * hasResults() с notName-фильтром.
     */
    function testHasResultsWithNotNameFilter(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->notName('.php')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertTrue($wf->hasResults());
    }

    // =====================================================================
    // HAS RESULTS WITH PATH FILTERS
    // =====================================================================

    /**
     * hasResults() с фильтром по пути.
     */
    function testHasResultsWithPathFilter(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->path('src')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertTrue($wf->hasResults());
    }

    /**
     * hasResults() с фильтром по пути, который ничего не находит.
     */
    function testHasResultsWithPathFilterNoMatch(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->path('nonexistent_path_xyz')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertFalse($wf->hasResults());
    }

    /**
     * hasResults() с notPath-фильтром, исключающим всё.
     */
    function testHasResultsWithNotPathExcludingAll(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->flatFixtureDir)->files()->notPath('')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertFalse($wf->hasResults());
    }

    // =====================================================================
    // HAS RESULTS WITH DEPTH FILTER
    // =====================================================================

    /**
     * hasResults() с depth-фильтром, который находит результаты.
     */
    function testHasResultsWithDepthMatch(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->deepFixtureDir)->files()->depth(0)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertTrue($wf->hasResults());
    }

    /**
     * hasResults() с depth-фильтром, который не находит результатов.
     */
    function testHasResultsWithDepthNoMatch(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->flatFixtureDir)->files()->depth(99)->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertFalse($wf->hasResults());
    }

    // =====================================================================
    // HAS RESULTS WITH COMBINED FILTERS
    // =====================================================================

    /**
     * hasResults() с комбинацией фильтров (имя + путь).
     */
    function testHasResultsWithCombinedFilters(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()
            ->name('.php')
            ->path('src')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertTrue($wf->hasResults());
    }

    /**
     * hasResults() с комбинацией фильтров, где путь не существует.
     */
    function testHasResultsWithCombinedFiltersNoMatch(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()
            ->name('.php')
            ->path('nonexistent_path')
            ->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertFalse($wf->hasResults());
    }

    // =====================================================================
    // HAS RESULTS WITH MULTIPLE IN DIRECTORIES
    // =====================================================================

    /**
     * hasResults() с несколькими директориями поиска.
     */
    function testHasResultsWithMultipleIn(): void
    {
        $wf = new WinDirFinder();
        $wf->in([$this->fixtureDir, $this->comboFixtureDir])->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertTrue($wf->hasResults());
    }

    // =====================================================================
    // HAS RESULTS WITH IGNORE DOT FILES
    // =====================================================================

    /**
     * hasResults() с ignoreDotFiles(true) на фикстурах с точечными файлами.
     */
    function testHasResultsWithIgnoreDotFiles(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->comboFixtureDir)->files()->ignoreVCS(false);

        $this->assertTrue($wf->hasResults());
    }

    // =====================================================================
    // HAS RESULTS WITH SORTING (sorting should not affect result)
    // =====================================================================

    /**
     * hasResults() работает корректно при включённой сортировке.
     */
    function testHasResultsWithSorting(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->flatFixtureDir)->files()->sortByName()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertTrue($wf->hasResults());
    }

    /**
     * hasResults() работает корректно при включённой сортировке и отсутствии результатов.
     */
    function testHasResultsWithSortingNoMatch(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->flatFixtureDir)->files()->name('nonexistent_xyz')->sortByName()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertFalse($wf->hasResults());
    }

    // =====================================================================
    // HAS RESULTS ON UNICODE FIXTURES
    // =====================================================================

    /**
     * hasResults() на юникод-фикстурах.
     */
    function testHasResultsOnUnicodeFixtures(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->unicodeFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertTrue($wf->hasResults());
    }

    /**
     * hasResults() на юникод-фикстурах с фильтром.
     */
    function testHasResultsOnUnicodeFixturesWithFilter(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->unicodeFixtureDir)->files()->name('.txt')->ignoreDotFiles(false)->ignoreVCS(false);

        $this->assertTrue($wf->hasResults());
    }
}