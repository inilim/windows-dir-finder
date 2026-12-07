<?php

declare(strict_types=1);

namespace Inilim\Test;

use Inilim\WinDirFinder\EntryParser;
use Inilim\WinDirFinder\Filter;
use Inilim\WinDirFinder\Mode;
use Inilim\WinDirFinder\Output;
use Inilim\WinDirFinder\PrepareOutput;
use Inilim\WinDirFinder\SplFileInfo;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class Cp866OutputTest extends TestCase
{
    private function toCp866(string $utf8): string
    {
        if (!\function_exists('mb_convert_encoding')) {
            $this->markTestSkipped('Для построения CP866-фикстур требуется расширение mbstring.');
        }

        return \mb_convert_encoding($utf8, 'CP866', 'UTF-8');
    }

    private function fromCp866(string $cp866): string
    {
        if (!\function_exists('mb_convert_encoding')) {
            $this->markTestSkipped('Для чтения CP866-фикстур требуется расширение mbstring.');
        }

        return \mb_convert_encoding($cp866, 'UTF-8', 'CP866');
    }

    function testPipelineParses1000Cp866NamesWithoutLoss(): void
    {
        $expectedCount   = 1000;
        $searchDirUtf8   = 'C:/Проекты/Данные';
        $searchDirCp866  = $this->toCp866($searchDirUtf8);
        $dirOperatingUtf8 = 'C:\\Проекты\\Данные';

        $lines   = [];
        $lines[] = ' Volume in drive C has no label.';
        $lines[] = ' Volume Serial Number is 1234-ABCD';
        $lines[] = '';
        $lines[] = ' Directory of ' . $this->toCp866($dirOperatingUtf8);
        $lines[] = '';
        $lines[] = '13.11.2026  12:12    <DIR>          .';
        $lines[] = '13.11.2026  12:12    <DIR>          ..';

        $totalBytes = 0;

        foreach (Cp866NameBuilder::generateNames($expectedCount) as $index => $name) {
            $size = Cp866NameBuilder::sizeForIndex($index);
            $totalBytes += $size;

            $lines[] = \sprintf(
                '13.11.2026  12:12 %15d %s',
                $size,
                $this->toCp866($name)
            );
        }

        $lines[] = '            ' . $expectedCount . ' File(s) ' . \sprintf('%15d', $totalBytes) . ' bytes';
        $lines[] = '               2 Dir(s)   123456789 bytes free';

        $cp866Output = \implode("\r\n", $lines) . "\r\n";

        // Sanity: фикстура — невалидный UTF-8. Именно на таком вводе
        // preg_replace('/.../u') возвращает null. Если это условие перестанет
        // выполняться — тест теряет смысл.
        $this->assertFalse(
            \mb_check_encoding($cp866Output, 'UTF-8'),
            'Фикстура должна содержать невалидные для UTF-8 байты CP866.'
        );

        $output = new Output(
            $cp866Output,
            Mode::FILES_AND_DIRS | Mode::IGNORE_DOT_FILES,
            $searchDirCp866,
        );

        $prepare = new PrepareOutput;

        $prepare->first($output);

        $this->assertNotSame(
            '',
            $output->value,
            'PrepareOutput::first() обнулил вывод: вероятно Str::unixNewLines() или LarStr::trim() используют preg_replace с /u и вернули null на CP866.'
        );

        $prepare->createTags($output);

        $this->assertNotSame(
            '',
            $output->value,
            'PrepareOutput::createTags() обнулил вывод: вероятно LarStr::trim() использует preg_replace с /u и вернул null на CP866.'
        );

        $this->assertStringContainsString(
            '<ptd>' . $searchDirCp866 . '</ptd>',
            $output->value,
            'После createTags() в выводе должен присутствовать <ptd> с CP866-байтами пути.'
        );

        $this->assertSame(
            $expectedCount,
            \substr_count($output->value, '<e>'),
            'Все ' . $expectedCount . ' CP866-записей должны быть обёрнуты в теги <e>.'
        );

        $filter  = new Filter;
        $parser  = new EntryParser;
        $entries = \iterator_to_array(
            $parser->parse($output, true, [], [], $filter),
            false
        );

        $this->assertCount(
            $expectedCount,
            $entries,
            'EntryParser::parse() должен вернуть запись для каждого CP866-имени — иначе байты где-то потерялись.'
        );

        foreach ($entries as $index => $entry) {
            $this->assertInstanceOf(SplFileInfo::class, $entry);
            $this->assertFalse(
                $entry->output_is_dir,
                'Запись #' . $index . ' неожиданно помечена как директория.'
            );
            $this->assertSame(
                Cp866NameBuilder::sizeForIndex($index),
                $entry->output_size,
                'Размер файла #' . $index . ' разобран неверно.'
            );

            $expectedName = Cp866NameBuilder::buildName($index);

            $this->assertSame(
                $expectedName,
                $this->fromCp866($entry->output_filename),
                'Имя файла #' . $index . ' потеряло CP866-байты или исказилось.'
            );
            $this->assertSame(
                $searchDirCp866 . '/' . $this->toCp866($expectedName),
                $entry->output_pathname,
                'Полный путь файла #' . $index . ' собран неверно.'
            );
            $this->assertSame(
                $searchDirCp866,
                $entry->search_dir,
                'search_dir должен совпадать с path_to_dir из Output (в CP866).'
            );
        }
    }
}