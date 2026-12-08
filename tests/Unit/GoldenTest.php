<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Tests\Unit;

use NiekNijland\Jumbo\Tests\GoldenCases;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GoldenTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function goldens(): iterable
    {
        foreach (GoldenCases::all() as $name => $json) {
            yield $name => [$name, $json];
        }
    }

    #[DataProvider('goldens')]
    public function test_the_client_output_is_byte_identical_to_the_golden_file(string $name, string $json): void
    {
        $path = __DIR__.'/../../golden/'.$name;

        $this->assertFileExists($path);
        $this->assertSame(file_get_contents($path), $json);
    }

    public function test_there_are_no_stray_golden_files(): void
    {
        $files = array_map('basename', glob(__DIR__.'/../../golden/*') ?: []);
        sort($files);
        $expected = array_keys(GoldenCases::all());
        sort($expected);

        $this->assertSame($expected, $files);
    }

    #[DataProvider('goldens')]
    public function test_every_golden_file_is_canonical_json(string $name, string $json): void
    {
        $this->assertStringEndsWith("\n", $json);
        $this->assertStringEndsNotWith("\n\n", $json);
        $this->assertStringNotContainsString("\r", $json);
        $this->assertStringNotContainsString("\t", $json);
        $this->assertStringNotContainsString('\\/', $json);
        $this->assertStringNotContainsString("\u{2014}", $json);
        $this->assertNotNull(json_decode($json), $name);
        $this->assertSame(0, preg_match('/^( {2})* (?! )/m', $json), 'Indentation must be a multiple of two spaces in '.$name);
    }
}
