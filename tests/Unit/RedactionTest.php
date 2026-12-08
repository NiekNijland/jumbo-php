<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Tests\Unit;

use NiekNijland\Jumbo\Data\Product;
use NiekNijland\Jumbo\Exception\JumboException;
use NiekNijland\Jumbo\Exception\Reason;
use NiekNijland\Jumbo\Http\Request;
use NiekNijland\Jumbo\Http\Response;
use NiekNijland\Jumbo\Testing\FakeJumbo;
use NiekNijland\Jumbo\Tests\JumboAssertions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RedactionTest extends TestCase
{
    use JumboAssertions;

    private const string SECRET = 'SECRET-UPSTREAM-BODY-5f3a';

    /**
     * @return array<string, array{Response}>
     */
    public static function leakyResponses(): array
    {
        return [
            'graphql error with message' => [Response::json(['data' => null, 'errors' => [['message' => self::SECRET, 'extensions' => ['code' => 'BAD_THING', 'stacktrace' => [self::SECRET]]]]])],
            'invalid shape' => [Response::json(['data' => ['product' => ['sku' => self::SECRET, 'title' => 5]]])],
            'html page' => [new Response(503, '<html>'.self::SECRET.'</html>', ['content-type' => 'text/html'])],
            'challenge' => [new Response(403, self::SECRET, ['content-type' => 'text/html'])],
            'not json' => [new Response(200, self::SECRET, ['content-type' => 'application/json'])],
        ];
    }

    #[DataProvider('leakyResponses')]
    public function test_upstream_content_never_reaches_messages_or_debug_output(Response $response): void
    {
        $fake = new FakeJumbo(options: ['readAttempts' => 1]);
        $fake->transport->on(FakeJumbo::PRODUCT, $response);

        try {
            $fake->client()->products()->get('1AB');
            $this->fail('Expected an exception.');
        } catch (JumboException $exception) {
            $this->assertStringNotContainsString(self::SECRET, $exception->getMessage());
            $this->assertStringNotContainsString(self::SECRET, print_r($exception, true));
            $this->assertStringNotContainsString(self::SECRET, var_export($exception->getTraceAsString(), true));
        }
    }

    public function test_only_a_well_formed_extension_code_is_carried(): void
    {
        $fake = new FakeJumbo(options: ['readAttempts' => 1]);
        $fake->seedGraphqlError(FakeJumbo::PRODUCT, 'lower case with spaces and secrets');

        $exception = $this->assertJumboError(Reason::Graphql, static fn (): Product => $fake->client()->products()->get('1AB'));

        $this->assertStringNotContainsString('secrets', $exception->getMessage());
    }

    public function test_response_and_request_debug_output_hides_bodies(): void
    {
        $this->assertStringNotContainsString(self::SECRET, print_r(new Response(200, self::SECRET), true));
        $this->assertStringNotContainsString(self::SECRET, print_r(new Request('POST', 'https://www.jumbo.com/api/graphql', body: self::SECRET), true));
    }
}
