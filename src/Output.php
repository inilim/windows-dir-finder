<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\LarStr;
use Inilim\Tool\Str;

/**
 * @internal \Inilim\WinDirFinder
 */
final class Output
{
    public string $value;

    function __construct(
        string $value,
    ) {
        $value = Str::unixNewLines($value, "\n");
        $value = LarStr::trim($value);
        $value = \strtr($value, ['\\' => '/']);
        $this->cleanup($value);
        $this->value = $value;
    }

    /**
     * @param string[] $regexes
     */
    function filter(array $regexes): self
    {
        if ([] === $regexes) {
            return $this;
        }

        $value = &$this->value;
        $value = (string) \preg_replace($regexes, '', $value);
        $this->cleanEmptyLine($value);
        $value = LarStr::trim($value);

        return $this;
    }

    private function cleanEmptyLine(string &$value): void
    {
        // Удаляет строки, которые содержат только пробельные символы и перенос строки
        $value = (string) \preg_replace('/^[ \t]*\R/m', '', $value);
    }

    private function cleanup(string &$value): void
    {
        $quote = static function (string $str): string {
            return \preg_quote($str, '/');
        };

        // TODO почему во всем проекте в регулярках есть "[ \t]+"?? почему не "\s+" утилита не отдает табуляцию

        $regexes = [];

        // Удаляет начальные пробелы в каждой строке
        $regexes[] = '/^\s+/m';

        // Удаляет итоговую строку вида "    7 File(s)      61334 bytes"
        $regexes[] = \sprintf(
            '/^\d+[ \t]+(?:%s).*$/mi',
            $quote('File(s)')
        );

        // Удаляет итоговую строку вида "   15 Dir(s)  152400809984 bytes free"
        $regexes[] = \sprintf(
            '/^\d+[ \t]+(?:%s).*$/mi',
            $quote('Dir(s)')
        );

        // Удаляет строку заголовка итогов вида "Total Files Listed:"
        $regexes[] = \sprintf(
            '/^(?:%s).*$/mi',
            $quote('Total Files')
        );

        // Удаляет строку серийного номера тома вида "Volume Serial Number is 823A-1B19"
        $regexes[] = \sprintf(
            '/^(?:%s).*$/mi',
            $quote('Volume Serial')
        );

        // Удаляет строку имени тома вида "Volume in drive D is Новый том"
        $regexes[] = \sprintf(
            '/^(?:%s).*$/mi',
            $quote('Volume in drive')
        );

        // Удаляет служебные строки текущей директории и родительской (<DIR> . и <DIR> ..)
        $regexes[] = \sprintf('/^.*[ \t]+%s[ \t]+\.+[ \t]*$/mi', $quote('<DIR>'));

        $value = (string) \preg_replace($regexes, '', $value);
        $this->cleanEmptyLine($value);

        $value = LarStr::trim($value);
    }
}
