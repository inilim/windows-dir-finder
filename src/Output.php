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
        public readonly string $path_to_dir,
        public int $prepare_mode = 0,
        public ?string $last_information = null,
        public int $count_dirs = -1,
        public int $count_files = -1,
        public int $count_entries = -1,
    ) {}
}
