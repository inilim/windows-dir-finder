<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\LarStr;
use Inilim\Tool\Str;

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
        $value = (string) \preg_replace('/^[ \t]*\R/m', '', $value);
    }

    private function cleanup(string &$value): void
    {
        $quote = static function (string $str): string {
            return \preg_quote($str, '/');
        };

        $regexes = [];

        $regexes[] = '/^[ \t]+/m';

        $regexes[] = \sprintf(
            '/^\d+[ \t]+(?:%s|%s).*$/miu',
            $quote('File(s)'),
            $quote('файлов')
        );
        $regexes[] = \sprintf(
            '/^\d+[ \t]+(?:%s|%s).*$/miu',
            $quote('Dir(s)'),
            $quote('папок')
        );
        $regexes[] = \sprintf(
            '/^(?:%s|%s).*$/miu',
            $quote('Total Files'),
            $quote('Всего файлов')
        );
        $regexes[] = \sprintf(
            '/^(?:%s|%s).*$/miu',
            $quote('Volume Serial'),
            $quote('Серийный номер тома')
        );
        $regexes[] = \sprintf(
            '/^(?:%s|%s).*$/miu',
            $quote('Volume in drive'),
            $quote('Том в устройстве')
        );
        $regexes[] = \sprintf('/^.*[ \t]+%s[ \t]+\.+[ \t]*$/mi', $quote('<DIR>'));

        $value = (string) \preg_replace($regexes, '', $value);
        $this->cleanEmptyLine($value);

        $value = LarStr::trim($value);
    }
}