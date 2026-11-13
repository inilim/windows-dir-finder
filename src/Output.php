<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\LarStr;
use Inilim\Tool\Str;

final class Output
{
    public string $value;

    function __construct(
        string $output,
    ) {
        $output = Str::unixNewLines($output, "\n");
        $output = LarStr::trim($output);
        $output = \strtr($output, ['\\' => '/']);
        $this->value = $output;
    }
}
