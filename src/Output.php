<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\LarStr;
use Inilim\Tool\Str;
use Inilim\Tool\VD;
use Inilim\WinDirFinder\Tool;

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
        // VD::de($this->value);
    }

    /**
     * Применяет дополнительные регулярные выражения фильтрации к выводу.
     *
     * @param string[] $regexes
     */
    function filter(array $regexes): self
    {
        if ([] === $regexes) {
            return $this;
        }

        $value = &$this->value;
        $value = (string) \preg_replace($regexes, '', $value);
        Tool::cleanEmptyLine($value);
        $value = LarStr::trim($value);

        return $this;
    }

    /**
     * Очищает вывод команды dir от служебной информации (заголовки томов, итоги и т.д.).
     */
    private function cleanup(string &$value): void
    {
        $quote = static function (string $str): string {
            return \preg_quote($str, '/');
        };

        $regexes = [];

        // Удаляет начальные пробелы в каждой строке
        $regexes[] = '/^\s+/m';

        // Удаляет итоговую строку вида "    7 File(s)      61334 bytes"
        $regexes[] = \sprintf(
            '/^\d+\s+(?:%s).*$/mi',
            $quote('File(s)')
        );

        // Удаляет итоговую строку вида "   15 Dir(s)  152400809984 bytes free"
        $regexes[] = \sprintf(
            '/^\d+\s+(?:%s).*$/mi',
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
        $regexes[] = \sprintf('/^.*\s+%s\s+\.+\s*$/mi', $quote('<DIR>'));

        $value = (string) \preg_replace($regexes, '', $value);
        Tool::cleanEmptyLine($value);
        $value = LarStr::trim($value);
    }
}
