<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

/**
 * @internal \Inilim\WinDirFinder
 */
abstract class Mode
{
    const
        SORT = 1 << 6,
        IGNORE_VCS_FILES = 1 << 5,
        REVERSE_SORTING = 1 << 4,
        IGNORE_DOT_FILES = 1 << 3,
        ONLY_DIRS = 1 << 2,
        ONLY_FILES = 1 << 1,
        FILES_AND_DIRS = 1 << 0
        // 
    ;
}
