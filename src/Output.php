<?php

declare(strict_types=1);

namespace Inilim\WinDirFinder;

use Inilim\Tool\LarStr;
use Inilim\Tool\Str;

final class Output
{
    public string $value;

    function __construct(
        string $output,
    ) {
        $output = Str::unixNewLines($output, "\n");
        $output = LarStr::trim($output);
        $output = \strtr($output, ['\\' => '/']);
        $output = self::cleanup($output);
        $this->value = $output;
    }

    /**
     * @param string[] $regexes
     */
    function filter(array $regexes): self
    {
        if ([] === $regexes) {
            return $this;
        }

        $value = (string) \preg_replace($regexes, '', $this->value);
        $value = (string) \preg_replace('/^[ \t]*\R/m', '', $value);
        $this->value = LarStr::trim($value);

        return $this;
    }

    private static function cleanup(string $output): string
    {
        /** @var \Closure(string): string $quote */
        $quote = static function (string $str): string {
            return \preg_quote($str, '/');
        };

        /** @var string[] $regexes */
        $regexes = [];

        // remove start space
        $regexes[] = '/^\s+/mi';

        //   503 Dir(s)    152803270656 bytes free
        $regexes[] = \sprintf('/^\d+\s%s.*$/mi', $quote('Dir(s)'));
        // Total Files Listed:
        $regexes[] = \sprintf('/^%s.*$/mi', $quote('Total Files'));
        //  Volume Serial Number is 823A-9B10
        $regexes[] = \sprintf('/^%s.*$/mi', $quote('Volume Serial'));
        //  Volume in drive D is Новый том
        $regexes[] = \sprintf('/^%s.*$/mi', $quote('Volume in drive'));
        // <DIR>          .
        // <DIR>          ..
        $regexes[] = \sprintf('/^.*\s+%s\s+\.+\s*$/mi', $quote('<DIR>'));
        // 4 File(s)         17595 bytes
        $regexes[] = \sprintf('/^\d+\s%s.*$/mi', $quote('File(s)'));

        $output = (string) \preg_replace($regexes, '', $output);
        $output = (string) \preg_replace('/^[ \t]*\R/m', '', $output);

        return LarStr::trim($output);
    }
}