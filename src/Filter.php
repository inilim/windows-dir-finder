<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

/**
 * @internal \Inilim\WinDirFinder
 */
class Filter
{
    const DELIMITER = '#';

    /**
     * @var string[]
     */
    public static array $defaultVcsPatterns = ['.svn', '_svn', 'CVS', '_darcs', '.arch-params', '.monotone', '.bzr', '.git', '.hg'];
    /**
     * @var string[]
     */
    public static array $customVcsPatterns = [];

    /**
     * @var string[]
     */
    public array $notNames = [];
    /**
     * @var string[]
     */
    public array $notNameRegexes = [];
    /**
     * @var string[]
     */
    public array $notNameGlobs = [];
    /**
     * @var string[]
     */
    public array $names = [];
    /**
     * @var string[]
     */
    public array $nameRegexes = [];
    /**
     * @var string[]
     */
    public array $nameGlobs = [];
    /**
     * @var string[]
     */
    public array $paths = [];
    /**
     * @var string[]
     */
    public array $pathRegexes = [];
    /**
     * @var string[]
     */
    public array $pathGlobs = [];
    /**
     * @var string[]
     */
    public array $notPaths = [];
    /**
     * @var string[]
     */
    public array $notPathRegexes = [];
    /**
     * @var string[]
     */
    public array $notPathGlobs = [];
    /**
     * @var int[]
     */
    public array $depths = [];
}
