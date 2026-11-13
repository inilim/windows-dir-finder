<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use DateTimeImmutable;
use Inilim\Tool\LarStr;

final readonly class Entry
{
    function __construct(
        public string $path,
        public string $name,
        public bool $isDir,
        public ?int $size,
        public ?DateTimeImmutable $modifiedAt,
        public string $root,
    ) {}

    function isFile(): bool
    {
        return !$this->isDir;
    }

    function isDirectory(): bool
    {
        return $this->isDir;
    }

    function getPathname(): string
    {
        return $this->path;
    }

    function getFilename(): string
    {
        return $this->name;
    }

    function getSize(): ?int
    {
        return $this->size;
    }

    function getMTime(): ?int
    {
        return $this->modifiedAt?->getTimestamp();
    }

    function getModifiedAt(): ?DateTimeImmutable
    {
        return $this->modifiedAt;
    }

    function getDepth(): int
    {
        $root = \rtrim($this->root, '\\/');
        $path = \rtrim($this->path, '\\/');

        if ($path === $root) {
            return 0;
        }

        $relative = \substr($path, \strlen($root));
        $relative = LarStr::trim($relative, '\\/');

        if ('' === $relative) {
            return 0;
        }

        return \substr_count($relative, '\\') + 1;
    }
}
