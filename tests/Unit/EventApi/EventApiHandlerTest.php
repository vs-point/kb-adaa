<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Tests\Unit\EventApi;

use PHPUnit\Framework\TestCase;
use VsPoint\KbAdaa\EventApi\EventApiHandler;
use VsPoint\KbAdaa\Exception\InvalidEventApiKeyException;
use VsPoint\KbAdaa\Exception\UnableToParseBodyFromResponse;
use VsPoint\KbAdaa\KbAdaaClient;

final class EventApiHandlerTest extends TestCase
{
    private EventApiHandler $handler;

    protected function setUp(): void
    {
        $this->handler = new EventApiHandler(KbAdaaClient::createSerializer());
    }

    public function testHandleEventParsesPayloadWhenApiKeyMatches(): void
    {
        $payload = $this->handler->handleEvent('{"eventCount": 5}', 'secret', 'secret');

        self::assertSame(5, $payload->eventCount);
    }

    public function testHandleEventRejectsWrongApiKey(): void
    {
        $this->expectException(InvalidEventApiKeyException::class);

        $this->handler->handleEvent('{"eventCount": 1}', 'secret', 'WRONG');
    }

    public function testHandleEventRejectsMalformedJson(): void
    {
        $this->expectException(UnableToParseBodyFromResponse::class);

        $this->handler->handleEvent('not-json', 'secret', 'secret');
    }

    public function testVersionResponse(): void
    {
        $json = $this->handler->versionResponseJson();

        self::assertJsonStringEqualsJsonString('{"version":"1.0"}', $json);
    }

    public function testErrorResponseJsonStructure(): void
    {
        $json = $this->handler->errorResponseJson('boom', code: 'BAD_REQUEST');

        self::assertJsonStringEqualsJsonString(
            '{"errors":[{"message":"boom","code":"BAD_REQUEST"}]}',
            $json,
        );
    }

    public function testErrorResponseJsonOmitsCodeWhenNull(): void
    {
        $json = $this->handler->errorResponseJson('boom');

        self::assertJsonStringEqualsJsonString('{"errors":[{"message":"boom"}]}', $json);
    }
}
