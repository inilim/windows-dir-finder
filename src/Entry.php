<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

// TODO Почему Entry когда как в symfony/finder это SplFileInfo?
// Мы же можем обернуть оригинальный SplFileInfo и переопределить методы
final readonly class Entry
{
    function __construct(
        public string $path,
        public string $name,
        public bool $isDir,
        public ?int $size,
        public ?\DateTimeImmutable $modifiedAt,
        public string $searchDir,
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
        // TODO почему тут path? а в методе pathname
        return $this->path;
    }

    function getFilename(): string
    {
        // TODO почему тут name? а в методе filename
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

    function getModifiedAt(): ?\DateTimeImmutable
    {
        return $this->modifiedAt;
    }

    /**
     * Глубина относительно директории поиска: корень = 0, прямые потомки = 1, и т.д.
     */
    function getDepth(): int
    {
        // TODO что тут происходит аааааа?, у нас всегда классические пути "/" мы же это гарантируем в output
        $searchDir = \strtr(\rtrim($this->searchDir, '\\/'), '\\', '/');
        $path = \strtr(\rtrim($this->path, '\\/'), '\\', '/');

        if ($searchDir === $path) {
            return 0;
        }

        $prefix = $searchDir . '/';

        if (!\str_starts_with($path, $prefix)) {
            return 0;
        }

        $relative = \substr($path, \strlen($prefix));

        if ('' === $relative) {
            return 0;
        }

        return \substr_count($relative, '/') + 1;
    }
}
