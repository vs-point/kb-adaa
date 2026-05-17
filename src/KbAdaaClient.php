<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa;

use Symfony\Component\PropertyInfo\Extractor\PhpDocExtractor;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\PropertyInfo\PropertyInfoExtractor;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Mapping\Factory\ClassMetadataFactory;
use Symfony\Component\Serializer\Mapping\Loader\AttributeLoader;
use Symfony\Component\Serializer\NameConverter\MetadataAwareNameConverter;
use Symfony\Component\Serializer\Normalizer\ArrayDenormalizer;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Serializer\SerializerInterface;
use VsPoint\KbAdaa\Config\ClientRegistrationConfigInterface;
use VsPoint\KbAdaa\Config\KbAdaaConfigInterface;
use VsPoint\KbAdaa\Config\OAuth2ConfigInterface;
use VsPoint\KbAdaa\EventApi\EventApiHandler;
use VsPoint\KbAdaa\Http\ClientRegistrationHttpClient;
use VsPoint\KbAdaa\Http\KbAdaaHttpClient;
use VsPoint\KbAdaa\Http\OAuth2HttpClient;
use VsPoint\KbAdaa\Serializer\BigDecimalNormalizer;
use VsPoint\KbAdaa\Serializer\CurrencyNormalizer;
use VsPoint\KbAdaa\Serializer\LocalDateNormalizer;
use VsPoint\KbAdaa\Serializer\LocalDateTimeNormalizer;
use VsPoint\KbAdaa\Serializer\TolerantBackedEnumNormalizer;
use VsPoint\KbAdaa\Serializer\ZonedDateTimeNormalizer;
use VsPoint\KbAdaa\Service\Adaa\AccountsService;
use VsPoint\KbAdaa\Service\Adaa\BalancesService;
use VsPoint\KbAdaa\Service\Adaa\EventSubscriptionsService;
use VsPoint\KbAdaa\Service\Adaa\StatementsService;
use VsPoint\KbAdaa\Service\Adaa\TransactionsService;
use VsPoint\KbAdaa\Service\ApplicationRegistration\ApplicationRegistrationService;
use VsPoint\KbAdaa\Service\ClientRegistrationService;
use VsPoint\KbAdaa\Service\OAuth2Service;
use VsPoint\KbAdaa\Token\TokenStorageInterface;

/**
 * Main entry point of the library.
 *
 * Bundles every sub-service into one object so callers can write `$client->accounts->list()`,
 * `$client->oauth2->refresh($refreshToken)` etc.
 *
 * **Required at construction:** {@see KbAdaaConfigInterface} + {@see TokenStorageInterface}.
 * **Optional:** {@see OAuth2ConfigInterface} (enables `$client->oauth2` and automatic access-token refresh
 * inside ADAA calls), {@see ClientRegistrationConfigInterface} (enables `$client->clientRegistration`).
 *
 * Stateless helpers — {@see ApplicationRegistrationService} and {@see EventApiHandler} — are always available.
 */
final class KbAdaaClient
{
    public readonly AccountsService $accounts;

    public readonly BalancesService $balances;

    public readonly TransactionsService $transactions;

    public readonly StatementsService $statements;

    public readonly EventSubscriptionsService $eventSubscriptions;

    public readonly ?OAuth2Service $oauth2;

    public readonly ?ClientRegistrationService $clientRegistration;

    public readonly ApplicationRegistrationService $applicationRegistration;

    public readonly EventApiHandler $eventApi;

    public function __construct(
        KbAdaaConfigInterface $config,
        TokenStorageInterface $tokenStorage,
        SerializerInterface $serializer,
        ?OAuth2ConfigInterface $oauth2Config = null,
        ?ClientRegistrationConfigInterface $clientRegistrationConfig = null,
    ) {
        $this->oauth2 = $oauth2Config !== null
            ? new OAuth2Service(new OAuth2HttpClient($oauth2Config), $oauth2Config, $serializer)
            : null;

        $adaaHttp = new KbAdaaHttpClient($config, $tokenStorage, $this->oauth2);

        $this->accounts = new AccountsService($adaaHttp, $serializer);
        $this->balances = new BalancesService($adaaHttp, $serializer);
        $this->transactions = new TransactionsService($adaaHttp, $serializer);
        $this->statements = new StatementsService($adaaHttp, $serializer);
        $this->eventSubscriptions = new EventSubscriptionsService($adaaHttp, $serializer);

        $this->clientRegistration = $clientRegistrationConfig !== null
            ? new ClientRegistrationService(new ClientRegistrationHttpClient($clientRegistrationConfig), $serializer)
            : null;

        $this->applicationRegistration = new ApplicationRegistrationService($serializer);
        $this->eventApi = new EventApiHandler($serializer);
    }

    public static function create(
        KbAdaaConfigInterface $config,
        TokenStorageInterface $tokenStorage,
        ?OAuth2ConfigInterface $oauth2Config = null,
        ?ClientRegistrationConfigInterface $clientRegistrationConfig = null,
    ): self {
        return new self(
            $config,
            $tokenStorage,
            self::createSerializer(),
            $oauth2Config,
            $clientRegistrationConfig,
        );
    }

    /**
     * Builds the Symfony Serializer pre-configured for KB ADAA wire formats.
     *
     * Order matters: BackedEnumNormalizer and the brick/* normalizers MUST be registered
     * before ObjectNormalizer so they take precedence on DTO properties.
     * MetadataAwareNameConverter is mandatory for `#[SerializedName]` to be honoured.
     */
    public static function createSerializer(): SerializerInterface
    {
        $classMetadataFactory = new ClassMetadataFactory(new AttributeLoader());
        $nameConverter = new MetadataAwareNameConverter($classMetadataFactory);

        $propertyInfo = new PropertyInfoExtractor(
            typeExtractors: [new PhpDocExtractor(), new ReflectionExtractor()],
        );

        $normalizers = [
            new TolerantBackedEnumNormalizer(),
            new BigDecimalNormalizer(),
            new CurrencyNormalizer(),
            new LocalDateNormalizer(),
            new LocalDateTimeNormalizer(),
            new ZonedDateTimeNormalizer(),
            new ArrayDenormalizer(),
            new ObjectNormalizer(
                classMetadataFactory: $classMetadataFactory,
                nameConverter: $nameConverter,
                propertyTypeExtractor: $propertyInfo,
            ),
        ];

        return new Serializer($normalizers, [
            'json' => new JsonEncoder(),
        ]);
    }
}
