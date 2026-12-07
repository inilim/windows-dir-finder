<?php

declare(strict_types=1);

namespace Inilim\Test;

/**
 * @internal
 */
final class Cp866NameBuilder
{
    private const SYLLABLES = [
        'данные',
        'файл',
        'тест',
        'пример',
        'документ',
        'отчёт',
        'архив',
        'письмо',
        'запрос',
        'проект',
        'изображение',
        'запись',
        'список',
        'задача',
        'шаблон',
        'версия',
        'модуль',
        'сервис',
        'ресурс',
        'конфиг',
    ];

    private const LETTERS = [
        'а', 'б', 'в', 'г', 'д', 'е', 'ё', 'ж', 'з', 'и',
        'й', 'к', 'л', 'м', 'н', 'о', 'п', 'р', 'с', 'т',
        'у', 'ф', 'х', 'ц', 'ч', 'ш', 'щ', 'ъ', 'ы', 'ь',
        'э', 'ю', 'я',
    ];

    private const SPECIAL_CHARS = [
        '-', '_', ' ', '(', ')', '[', ']', '+', '=', ',',
        '.', '!', '#', '$', '%', '&', "'", '@', ';', '^',
        '`', '{', '}', '~',
    ];

    /**
     * @return \Generator<int,string>
     */
    static function generateNames(int $count): \Generator
    {
        for ($i = 0; $i < $count; $i++) {
            yield $i => self::buildName($i);
        }
    }

    static function buildName(int $index): string
    {
        $lettersCount      = \count(self::LETTERS);
        $syllablesCount    = \count(self::SYLLABLES);
        $specialCharsCount = \count(self::SPECIAL_CHARS);

        $syllable = self::SYLLABLES[$index % $syllablesCount];
        $a        = self::LETTERS[$index % $lettersCount];
        $b        = self::LETTERS[\intdiv($index, $lettersCount) % $lettersCount];
        $c        = self::LETTERS[\intdiv($index, $lettersCount * $lettersCount) % $lettersCount];
        $special  = self::SPECIAL_CHARS[$index % $specialCharsCount];
        $spaceCount = 1 + ($index % 3);
        $number   = 1000 + $index;

        return $syllable
            . '_'
            . $a . $b . $c
            . '_'
            . $special
            . \str_repeat(' ', $spaceCount)
            . $number
            . '.txt';
    }

    static function sizeForIndex(int $index): int
    {
        return 100 + $index;
    }
}