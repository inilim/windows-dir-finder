<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

/**
 * @internal \Inilim\WinDirFinder
 */
final class Output
{
    function __construct(
        public string $value,
        public readonly int $mode,
        public readonly string $pathToDir,
    ) {}
}
