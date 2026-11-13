<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

/**
 * Представляет файл или директорию, найденные утилитой.
 * Оборачивает данные из вывода команды `dir`, предоставляя API,
 * аналогичный Symfony Finder SplFileInfo.
 */
final class SplFileInfo extends \SplFileInfo
{
    /**
     * @param string $pathname       Полный нормализованный путь (через "/")
     * @param string $filename       Имя файла или директории
     * @param bool   $isDir      Является ли записью директорией
     * @param int|null $size     Размер в байтах (null для директорий)
     * @param \DateTimeImmutable|null $modifiedAt Время последней модификации
     * @param string $searchDir  Корневая директория поиска
     */
    function __construct(
        public readonly string $pathname,
        public readonly string $filename,
        public readonly bool $isDir,
        public readonly ?int $size,
        public readonly ?\DateTimeImmutable $modifiedAt,
        public readonly string $searchDir,
    ) {
        parent::__construct($this->pathname);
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
        return $this->pathname;
    }

    /**
     * Возвращает имя файла или директории.
     */
    function getFilename(): string
    {
        return $this->filename;
    }

    /**
     * Возвращает размер файла в байтах.
     */
    function getSize(): int|false
    {
        return null !== $this->size
            ? $this->size
            : parent::getSize();
    }

    /**
     * Возвращает время последней модификации в формате Unix timestamp.
     */
    function getMTime(): int|false
    {
        return null !== $this->modifiedAt
            ? $this->modifiedAt->getTimestamp()
            : parent::getMTime();
    }

    /**
     * Глубина относительно директории поиска: корень = 0, прямые потомки = 1, и т.д.
     * Пути гарантированно используют прямой слэш "/" благодаря нормализации в Output.
     */
    function getDepth(): int
    {
        $searchDir = \rtrim($this->searchDir, '\\/');
        $path = \rtrim($this->pathname, '\\/');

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
