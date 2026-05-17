<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Service;

use Symfony\Component\Serializer\SerializerInterface;
use VsPoint\KbAdaa\Exception\UnableToParseBodyFromResponse;
use VsPoint\KbAdaa\Http\KbAdaaHttpClient;

abstract class AbstractApiService
{
    public function __construct(
        protected readonly KbAdaaHttpClient $client,
        protected readonly SerializerInterface $serializer,
    ) {
    }

    /**
     * GET request deserialised to $type.
     *
     * @template T of object
     * @param class-string<T>          $type
     * @param array<string, string|int> $query
     * @return T
     */
    protected function doGet(string $path, string $type, array $query = []): object
    {
        $response = $this->client->get($path, $query);
        $body = (string) $response->getBody();

        try {
            return $this->serializer->deserialize($body, $type, 'json');
        } catch (\Throwable $e) {
            throw new UnableToParseBodyFromResponse($body, $e);
        }
    }

    /**
     * GET request deserialised to an array of $elementType.
     *
     * @template T of object
     * @param class-string<T>           $elementType
     * @param array<string, string|int> $query
     * @return T[]
     */
    protected function doGetList(string $path, string $elementType, array $query = []): array
    {
        $response = $this->client->get($path, $query);
        $body = (string) $response->getBody();

        try {
            /** @var T[] $result */
            $result = $this->serializer->deserialize($body, $elementType . '[]', 'json');

            return $result;
        } catch (\Throwable $e) {
            throw new UnableToParseBodyFromResponse($body, $e);
        }
    }

    /**
     * POST a serialisable payload, deserialise the JSON response to $responseType.
     *
     * @template T of object
     * @param class-string<T> $responseType
     * @return T
     */
    protected function doPost(string $path, object $payload, string $responseType): object
    {
        $jsonBody = $this->serializer->serialize($payload, 'json');
        $response = $this->client->postJson($path, $jsonBody);
        $body = (string) $response->getBody();

        try {
            return $this->serializer->deserialize($body, $responseType, 'json');
        } catch (\Throwable $e) {
            throw new UnableToParseBodyFromResponse($body, $e);
        }
    }

    protected function doDelete(string $path): void
    {
        $this->client->delete($path);
    }
}
