<?php

declare(strict_types=1);

namespace Inilim\Test;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * TODO нужно проверить все тесты на дубли и убрать лишние или обьединить
 * 
 * @internal
 */
abstract class BaseWinDirFinderTestCase extends TestCase
{
    protected string $fixtureDir;
    protected string $flatFixtureDir;
    protected string $sizeFixtureDir;
    protected string $vcsFixtureDir;
    protected string $comboFixtureDir;
    protected string $deepFixtureDir;
    protected string $unicodeFixtureDir;
    protected ?string $spaceFixtureDir = null;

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

    protected function removeDir(string $dir): void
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
    protected function createSpaceFixtures(): string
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
    protected function collectRelativePaths(iterable $finder, string $baseDir, bool $sort): array
    {
        $paths    = [];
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
    protected function collectMultiRelativePaths(iterable $finder, array $baseDirs, bool $sort): array
    {
        $paths           = [];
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
            $rel  = $file->getFilename();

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
}
