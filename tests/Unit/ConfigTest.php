<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Tests\Unit;

use NiekNijland\Jumbo\Config;
use NiekNijland\Jumbo\Exception\Reason;
use NiekNijland\Jumbo\Jumbo;
use NiekNijland\Jumbo\Tests\JumboAssertions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    use JumboAssertions;

    public function test_defaults(): void
    {
        $config = new Config;

        $this->assertSame('jumbo-php/0.1.0 (read-only)', $config->userAgent);
        $this->assertSame('jumbo-php', $config->clientName);
        $this->assertSame('0.1.0', $config->clientVersion);
        $this->assertSame(20, $config->timeout);
        $this->assertSame(5, $config->connectTimeout);
        $this->assertSame(2, $config->readAttempts);
        $this->assertSame(300, $config->requestInterval);
        $this->assertSame('https://www.jumbo.com', $config->baseUrl);
        $this->assertNull($config->transport);
        $this->assertNull($config->clock);
    }

    public function test_read_attempts_are_clamped_and_the_base_url_loses_trailing_slashes(): void
    {
        $this->assertSame(1, (new Config(readAttempts: -4))->readAttempts);
        $this->assertSame(3, (new Config(readAttempts: 9))->readAttempts);
        $this->assertSame('http://localhost:8080', (new Config(baseUrl: 'http://localhost:8080//'))->baseUrl);
        $this->assertSame(0, (new Config(requestInterval: 0))->requestInterval);
        $this->assertSame(60_000, (new Config(requestInterval: 60_000))->requestInterval);
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>}>
     */
    public static function invalidOptions(): iterable
    {
        yield 'empty user agent' => [['userAgent' => '']];
        yield 'multi-line user agent' => [['userAgent' => "a\nb"]];
        yield 'browser user agent' => [['userAgent' => 'Mozilla/5.0 (Macintosh) AppleWebKit/537.36 Chrome/120.0 Safari/537.36']];
        yield 'firefox user agent' => [['userAgent' => 'Mozilla/5.0 Gecko/20100101 Firefox/120.0']];
        yield 'empty client name' => [['clientName' => '']];
        yield 'client name with a space' => [['clientName' => 'my app']];
        yield 'client name too long' => [['clientName' => str_repeat('a', 65)]];
        yield 'the website client name' => [['clientName' => 'JUMBO_WEB']];
        yield 'another Jumbo client name' => [['clientName' => 'jumbo_app']];
        yield 'empty client version' => [['clientVersion' => '']];
        yield 'client version with a space' => [['clientVersion' => '1 0']];
        yield 'timeout zero' => [['timeout' => 0]];
        yield 'connect timeout zero' => [['connectTimeout' => 0]];
        yield 'negative interval' => [['requestInterval' => -1]];
        yield 'huge interval' => [['requestInterval' => 60_001]];
        yield 'ftp base url' => [['baseUrl' => 'ftp://example.test']];
        yield 'no host' => [['baseUrl' => 'https://']];
        yield 'credentials in url' => [['baseUrl' => 'https://user:pass@example.test']];
        yield 'password in url' => [['baseUrl' => 'https://:pass@example.test']];
        yield 'query in url' => [['baseUrl' => 'https://example.test?a=1']];
        yield 'fragment in url' => [['baseUrl' => 'https://example.test#a']];
        yield 'space in url' => [['baseUrl' => 'https://example .test']];
        yield 'control character in url' => [['baseUrl' => "https://example.test/\x01"]];
        yield 'not a url' => [['baseUrl' => 'not a url']];
        yield 'unparsable url' => [['baseUrl' => 'http:///']];
    }

    /**
     * @param  array<string, mixed>  $options
     */
    #[DataProvider('invalidOptions')]
    public function test_invalid_values_fail_at_construction_with_a_configuration_error(array $options): void
    {
        $this->assertJumboError(Reason::Configuration, static fn (): Config => new Config(...$options));
    }

    public function test_honest_custom_identification_is_accepted(): void
    {
        $config = new Config(userAgent: 'my-app/1.0 (+https://example.com/contact)', clientName: 'my-app', clientVersion: '2026.12+build.7');

        $this->assertSame('my-app', $config->clientName);
        $this->assertSame('2026.12+build.7', $config->clientVersion);
    }

    public function test_debug_output_shows_only_config_fields(): void
    {
        $debug = print_r(new Config, true);

        $this->assertStringContainsString('jumbo-php/0.1.0', $debug);
        $this->assertStringContainsString('requestInterval', $debug);
        $this->assertStringNotContainsString('transport', $debug);
        $this->assertStringNotContainsString('clock', $debug);
        $this->assertSame(
            ['userAgent', 'clientName', 'clientVersion', 'timeout', 'connectTimeout', 'readAttempts', 'requestInterval', 'baseUrl'],
            array_keys((new Config)->__debugInfo()),
        );
    }

    public function test_the_client_is_built_from_a_default_config(): void
    {
        $jumbo = new Jumbo;

        $this->assertSame($jumbo->products(), $jumbo->products());
        $this->assertNotSame($jumbo->categories(), $jumbo->promotions());
        $this->assertNotSame($jumbo->stores(), $jumbo->recipes());
    }
}
