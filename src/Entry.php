<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use DateTimeImmutable;

final readonly class Entry
{
    public function __construct(
        public string $path,
        public string $name,
        public bool $isDir,
        public ?int $size,
        public ?DateTimeImmutable $modifiedAt,
        public string $root,
    ) {
    }

    public function isFile(): bool
    {
        return !$this->isDir;
    }

    public function isDirectory(): bool
    {
        return $this->isDir;
    }

    public function getPathname(): string
    {
        return $this->path;
    }

    public function getFilename(): string
    {
        return $this->name;
    }

    public function getSize(): ?int
    {
        return $this->size;
    }

    public function getMTime(): ?int
    {
        return $this->modifiedAt?->getTimestamp();
    }

    public function getModifiedAt(): ?DateTimeImmutable
    {
        return $this->modifiedAt;
    }

    public function getDepth(): int
    {
        $root = rtrim($this->root, '\\/');
        $path = rtrim($this->path, '\\/');

        if ($path === $root) {
            return 0;
        }

        $relative = substr($path, strlen($root));
        $relative = trim($relative, '\\/');

        if ($relative === '') {
            return 0;
        }

        return substr_count($relative, '\\') + 1;
    }
}