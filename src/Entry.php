<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

/**
 * Представляет файл или директорию, найденные утилитой.
 * Оборачивает данные из вывода команды `dir`, предоставляя API,
 * аналогичный Symfony Finder SplFileInfo.
 */
final readonly class Entry extends \SplFileInfo
{
    /**
     * @param string $path       Полный нормализованный путь (через "/")
     * @param string $name       Имя файла или директории
     * @param bool   $isDir      Является ли записью директорией
     * @param int|null $size     Размер в байтах (null для директорий)
     * @param \DateTimeImmutable|null $modifiedAt Время последней модификации
     * @param string $searchDir  Корневая директория поиска
     */
    function __construct(
        public string $path,
        public string $name,
        public bool $isDir,
        public ?int $size,
        public ?\DateTimeImmutable $modifiedAt,
        public string $searchDir,
    ) {
        parent::__construct($this->path);
    }

    /**
     * {@inheritdoc}
     */
    function isFile(): bool
    {
        return !$this->isDir;
    }

    /**
     * {@inheritdoc}
     */
    function isDir(): bool
    {
        return $this->isDir;
    }

    /**
     * Возвращает полный нормализованный путь.
     */
    function getPathname(): string
    {
        return $this->path;
    }

    /**
     * Возвращает имя файла или директории.
     */
    function getFilename(): string
    {
        return $this->name;
    }

    /**
     * Возвращает размер файла в байтах.
     */
    function getSize(): int|false
    {
        return $this->size ?? false;
    }

    /**
     * Возвращает время последней модификации в формате Unix timestamp.
     */
    function getMTime(): int|false
    {
        return $this->modifiedAt?->getTimestamp() ?? false;
    }

    /**
     * Возвращает объект DateTimeImmutable времени последней модификации.
     */
    function getModifiedAt(): ?\DateTimeImmutable
    {
        return $this->modifiedAt;
    }

    /**
     * Глубина относительно директории поиска: корень = 0, прямые потомки = 1, и т.д.
     * Пути гарантированно используют прямой слэш "/" благодаря нормализации в Output.
     */
    function getDepth(): int
    {
        $searchDir = \rtrim($this->searchDir, '\\/');
        $path = \rtrim($this->path, '\\/');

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