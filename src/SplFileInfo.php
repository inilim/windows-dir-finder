<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

/**
 */
final class SplFileInfo extends \SplFileInfo
{
    function __construct(
        public readonly string $output_pathname,
        public readonly string $output_filename,
        public readonly bool $output_is_dir,
        public readonly ?int $output_size,
        public readonly \DateTimeImmutable $output_modified_at,
        public readonly string $search_dir,
    ) {
        parent::__construct($this->output_pathname);
    }
}
