<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Tests\Unit\Http;

use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use VsPoint\KbAdaa\Exception\ForbiddenException;
use VsPoint\KbAdaa\Exception\InvalidRequestException;
use VsPoint\KbAdaa\Exception\KbAdaaApiException;
use VsPoint\KbAdaa\Exception\NotFoundException;
use VsPoint\KbAdaa\Exception\RateLimitException;
use VsPoint\KbAdaa\Exception\UnauthorisedException;
use VsPoint\KbAdaa\Http\ErrorMapper;

final class ErrorMapperTest extends TestCase
{
    /**
     * @return iterable<string, array{int, class-string<KbAdaaApiException>}>
     */
    public static function statusCodes(): iterable
    {
        yield '400 → InvalidRequest' => [400, InvalidRequestException::class];
        yield '401 → Unauthorised' => [401, UnauthorisedException::class];
        yield '403 → Forbidden' => [403, ForbiddenException::class];
        yield '404 → NotFound' => [404, NotFoundException::class];
        yield '429 → RateLimit' => [429, RateLimitException::class];
        yield '500 → generic' => [500, KbAdaaApiException::class];
    }

    /**
     * @param class-string<KbAdaaApiException> $expected
     */
    #[DataProvider('statusCodes')]
    public function testMapsStatusToTypedException(int $status, string $expected): void
    {
        $e = $this->badResponse($status, '{"errors":[{"code":"INVALID_TOKEN","message":"x"}]}');

        $mapped = ErrorMapper::fromBadResponse($e, 'GET', '/adaa/v2/accounts');

        self::assertInstanceOf($expected, $mapped);
        self::assertSame($status, $mapped->getHttpStatus());
        self::assertSame('INVALID_TOKEN', $mapped->getErrorCode());
    }

    public function testNoErrorCodeWhenBodyIsNotJson(): void
    {
        $e = $this->badResponse(500, '<html>oops</html>');

        $mapped = ErrorMapper::fromBadResponse($e, 'GET', '/x');

        self::assertNull($mapped->getErrorCode());
        self::assertSame('<html>oops</html>', $mapped->getResponseBody());
    }

    public function testRateLimitExceptionReadsRetryAfterHeader(): void
    {
        $response = new Response(429, ['Retry-After' => '60'], '{"errors":[{"code":"REQUEST_IS_THROTTLED"}]}');
        $e = new BadResponseException('throttled', new Request('GET', '/x'), $response);

        $mapped = ErrorMapper::fromBadResponse($e, 'GET', '/x');

        self::assertInstanceOf(RateLimitException::class, $mapped);
        self::assertSame(60, $mapped->getRetryAfterSeconds());
        self::assertSame('REQUEST_IS_THROTTLED', $mapped->getErrorCode());
    }

    private function badResponse(int $status, string $body): BadResponseException
    {
        return new BadResponseException(
            'err',
            new Request('GET', '/x'),
            new Response($status, [], $body),
        );
    }
}
