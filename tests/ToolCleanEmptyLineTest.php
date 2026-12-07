<?php
declare(strict_types=1);
namespace Inilim\Test;
use Inilim\WinDirFinder\Tool;
use PHPUnit\Framework\TestCase;
/**
 * @internal
 */
final class ToolCleanEmptyLineTest extends TestCase
{
    /**
     * Полностью пустые строки (только перенос) удаляются.
     */
    function testRemovesEmptyLines(): void
    {
        $value = "line1\n\nline2";
        Tool::cleanEmptyLine($value);
        $this->assertSame("line1\nline2", $value);
    }
    /**
     * Строки, содержащие только пробелы, удаляются.
     */
    function testRemovesWhitespaceOnlyLines(): void
    {
        $value = "line1\n   \nline2";
        Tool::cleanEmptyLine($value);
        $this->assertSame("line1\nline2", $value);
    }
    /**
     * Строки, содержащие только табуляцию, удаляются.
     */
    function testRemovesTabOnlyLines(): void
    {
        $value = "line1\n\t\nline2";
        Tool::cleanEmptyLine($value);
        $this->assertSame("line1\nline2", $value);
    }
    /**
     * Строки со смешанными горизонтальными пробелами (пробел + табуляция) удаляются.
     */
    function testRemovesMixedWhitespaceLines(): void
    {
        $value = "line1\n \t \nline2";
        Tool::cleanEmptyLine($value);
        $this->assertSame("line1\nline2", $value);
    }
    /**
     * Непустые строки сохраняются без изменений.
     */
    function testPreservesNonEmptyLines(): void
    {
        $value = "line1\nline2\nline3";
        Tool::cleanEmptyLine($value);
        $this->assertSame("line1\nline2\nline3", $value);
    }
    /**
     * Строки с текстом, начинающиеся с пробелов, НЕ удаляются
     * (пробел в начале — валидный символ, строка не пустая).
     */
    function testPreservesLinesWithLeadingWhitespace(): void
    {
        $value = "line1\n  line2\nline3";
        Tool::cleanEmptyLine($value);
        $this->assertSame("line1\n  line2\nline3", $value);
    }
}