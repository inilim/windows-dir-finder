<?php

declare(strict_types=1);

namespace Inilim\Test;

use Inilim\WinDirFinder\Output;
use Inilim\WinDirFinder\WinDirFinder;
use Symfony\Component\Finder\Finder;

/**
 * @internal
 */
final class WinDirFinderQuoteTest extends BaseWinDirFinderTestCase
{
    /**
     * @var string[]
     */
    private const FILES_WITH_QUOTE_IN_NAME = [
        "it's dir with spaces/it's file.txt",
        "name'vulnerability_command.txt",
    ];

    /**
     * @var string[]
     */
    private const DIR_WITH_QUOTE_FILES = [
        'inner.txt',
        "sub'dir/deep.txt",
    ];

    private string $quoteFixtureDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->quoteFixtureDir = __DIR__ . '/quote_fixtures';
    }

    function testInDirWithSingleQuoteFindsFiles(): void
    {
        $dir = $this->quoteFixtureDir . "/dir'with_quote";
        $wf = new WinDirFinder();
        $wf->in($dir)->files()->ignoreDotFiles(false)->ignoreVCS(false);
        $this->assertSame(
            self::DIR_WITH_QUOTE_FILES,
            $this->collectRelativePaths($wf, $dir, true)
        );
    }

    function testInDirWithSingleQuoteMatchesSymfonyFinder(): void
    {
        $dir = $this->quoteFixtureDir . "/dir'with_quote";
        $sf = new Finder();
        $sf->in($dir)->files()->ignoreDotFiles(false)->ignoreVCS(false);
        $wf = new WinDirFinder();
        $wf->in($dir)->files()->ignoreDotFiles(false)->ignoreVCS(false);
        $this->assertSame(
            $this->collectRelativePaths($sf, $dir, true),
            $this->collectRelativePaths($wf, $dir, true)
        );
    }

    function testInDirWithSingleQuoteUsingBackslashes(): void
    {
        $dir = \str_replace('/', '\\', $this->quoteFixtureDir . "/dir'with_quote");
        $wf = new WinDirFinder();
        $wf->in($dir)->files()->ignoreDotFiles(false)->ignoreVCS(false);
        $this->assertSame(
            self::DIR_WITH_QUOTE_FILES,
            $this->collectRelativePaths($wf, $dir, true)
        );
    }

    function testInDuplicateQuotedDirThrows(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->quoteFixtureDir . "/dir'with_quote");
        $this->expectException(\InvalidArgumentException::class);
        $wf->in($this->quoteFixtureDir . "/dir'with_quote");
    }

    function testQuoteFixturesRootMatchesSymfonyFinder(): void
    {
        $sf = new Finder();
        $sf->in($this->quoteFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);
        $wf = new WinDirFinder();
        $wf->in($this->quoteFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);
        $this->assertSame(
            $this->collectRelativePaths($sf, $this->quoteFixtureDir, true),
            $this->collectRelativePaths($wf, $this->quoteFixtureDir, true)
        );
    }

    function testFileWithQuoteInNameIsPreserved(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->quoteFixtureDir)->files()->nameContains("name'vulnerability_command")->ignoreDotFiles(false)->ignoreVCS(false);
        $array = $wf->toArray();
        $this->assertCount(1, $array);
        $entry = $array[0];
        $this->assertSame("name'vulnerability_command.txt", $entry->output_filename);
        $this->assertFalse($entry->output_is_dir);
        $this->assertSame(0, $entry->output_size);
        $this->assertStringEndsWith(
            "/name'vulnerability_command.txt",
            \str_replace('\\', '/', $entry->output_pathname)
        );
    }

    function testNameContainsQuote(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->quoteFixtureDir)->files()->nameContains("'")->ignoreDotFiles(false)->ignoreVCS(false);
        $this->assertSame(
            self::FILES_WITH_QUOTE_IN_NAME,
            $this->collectRelativePaths($wf, $this->quoteFixtureDir, true)
        );
    }

    function testNameRegexQuote(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->quoteFixtureDir)->files()->nameRegex("/'/")->ignoreDotFiles(false)->ignoreVCS(false);
        $this->assertSame(
            self::FILES_WITH_QUOTE_IN_NAME,
            $this->collectRelativePaths($wf, $this->quoteFixtureDir, true)
        );
    }

    function testNameGlobQuote(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->quoteFixtureDir)->files()->nameGlob("*'*")->ignoreDotFiles(false)->ignoreVCS(false);
        $this->assertSame(
            self::FILES_WITH_QUOTE_IN_NAME,
            $this->collectRelativePaths($wf, $this->quoteFixtureDir, true)
        );
    }

    function testNotNameContainsQuote(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->quoteFixtureDir)->files()->notNameContains("'")->ignoreDotFiles(false)->ignoreVCS(false);
        $this->assertSame(
            [
                "dir'&echo injected&'/payload.txt",
                "dir'with_quote/inner.txt",
                "dir'with_quote/sub'dir/deep.txt",
                'regular.txt',
            ],
            $this->collectRelativePaths($wf, $this->quoteFixtureDir, true)
        );
    }

    function testPathContainsQuote(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->quoteFixtureDir)->files()->pathContains("'")->ignoreDotFiles(false)->ignoreVCS(false);
        $this->assertSame(
            [
                "dir'&echo injected&'/payload.txt",
                "dir'with_quote/inner.txt",
                "dir'with_quote/sub'dir/deep.txt",
                "it's dir with spaces/it's file.txt",
                "name'vulnerability_command.txt",
            ],
            $this->collectRelativePaths($wf, $this->quoteFixtureDir, true)
        );
    }

    function testNotPathContainsQuote(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->quoteFixtureDir)->files()->notPathContains("'")->ignoreDotFiles(false)->ignoreVCS(false);
        $this->assertSame(
            ['regular.txt'],
            $this->collectRelativePaths($wf, $this->quoteFixtureDir, true)
        );
    }

    function testDirectoriesWithQuoteNames(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->quoteFixtureDir)->directories()->ignoreDotFiles(false)->ignoreVCS(false);
        $this->assertSame(
            [
                "dir'&echo injected&'",
                "dir'with_quote",
                "dir'with_quote/sub'dir",
                "it's dir with spaces",
            ],
            $this->collectRelativePaths($wf, $this->quoteFixtureDir, true)
        );
    }

    function testMultipleInWithQuotedDirs(): void
    {
        $dirs = [
            $this->quoteFixtureDir . "/dir'with_quote",
            $this->quoteFixtureDir . "/it's dir with spaces",
            $this->quoteFixtureDir . "/dir'&echo injected&'",
        ];
        $sf = new Finder();
        $sf->in($dirs)->files()->ignoreDotFiles(false)->ignoreVCS(false);
        $wf = new WinDirFinder();
        $wf->in($dirs)->files()->ignoreDotFiles(false)->ignoreVCS(false);
        $wfPaths = $this->collectMultiRelativePaths($wf, $dirs, true);
        $this->assertSame(
            $this->collectMultiRelativePaths($sf, $dirs, true),
            $wfPaths
        );
        $this->assertSame(
            ['inner.txt', "it's file.txt", 'payload.txt', "sub'dir/deep.txt"],
            $wfPaths
        );
    }

    function testAmpersandPayloadDirDoesNotExecuteCommand(): void
    {
        $dir = $this->quoteFixtureDir . "/dir'&echo injected&'";
        $wf = new WinDirFinder();
        $wf->in($dir)->files()->ignoreDotFiles(false)->ignoreVCS(false);
        $this->assertSame(
            ['payload.txt'],
            $this->collectRelativePaths($wf, $dir, true)
        );
        $outputs = \iterator_to_array($wf->yieldOutputs(), false);
        $this->assertCount(1, $outputs);
        $this->assertInstanceOf(Output::class, $outputs[0]);
        $this->assertSame(0, \preg_match('/^injected\h*$/m', $outputs[0]->value));
    }

    function testYieldOutputsContainsQuotedPathToDir(): void
    {
        $dir = $this->quoteFixtureDir . "/dir'with_quote";
        $wf = new WinDirFinder();
        $wf->in($dir);
        $outputs = \iterator_to_array($wf->yieldOutputs(), false);
        $this->assertCount(1, $outputs);
        $this->assertInstanceOf(Output::class, $outputs[0]);
        $this->assertStringContainsString("dir'with_quote", $outputs[0]->path_to_dir);
        $this->assertNotSame('', $outputs[0]->value);
    }

    function testCountAndToArrayWithQuotedNames(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->quoteFixtureDir)->files()->ignoreDotFiles(false)->ignoreVCS(false);
        $array = $wf->toArray();
        $this->assertCount(6, $array);
        $this->assertSame(\count($array), $wf->count());
        foreach ($array as $item) {
            $this->assertInstanceOf(\SplFileInfo::class, $item);
            $this->assertFalse($item->output_is_dir);
        }
    }

    function testSortByNameWithQuotedNames(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->quoteFixtureDir)->files()->sortByName()->ignoreDotFiles(false)->ignoreVCS(false);
        $array = $wf->toArray();
        $this->assertNotEmpty($array);
        $names = [];
        foreach ($array as $f) {
            $names[] = $f->output_filename;
        }
        for ($i = 1, $count = \count($names); $i < $count; $i++) {
            $this->assertLessThanOrEqual(0, \strcasecmp($names[$i - 1], $names[$i]));
        }
    }

    function testHasResultsWithQuotedDir(): void
    {
        $wf = new WinDirFinder();
        $wf->in($this->quoteFixtureDir . "/dir'with_quote")->files()->ignoreDotFiles(false)->ignoreVCS(false);
        $this->assertTrue($wf->hasResults());
    }
}
