<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

/**
 * @internal \Inilim\WinDirFinder
 */
abstract class PrepareMode
{
    const
        TOTAL_ENTRIES = 1 << 5,
        TOTAL_DIRS = 1 << 4,
        TOTAL_FILES = 1 << 3,
        LAST_INFORMATION = 1 << 2,
        CREATE_TAGS = 1 << 1,
        FIRST = 1 << 0
        // 
    ;
}
