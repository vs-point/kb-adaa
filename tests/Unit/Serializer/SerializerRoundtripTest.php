<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Tests\Unit\Serializer;

use Brick\Math\BigDecimal;
use Brick\Money\Currency;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\SerializerInterface;
use VsPoint\KbAdaa\DTO\Account\Account;
use VsPoint\KbAdaa\DTO\Balance\Balance;
use VsPoint\KbAdaa\DTO\Transaction\Transaction;
use VsPoint\KbAdaa\DTO\Transaction\TransactionListResponse;
use VsPoint\KbAdaa\Enum\BalanceType;
use VsPoint\KbAdaa\Enum\CreditDebitIndicator;
use VsPoint\KbAdaa\Enum\TransactionStatus;
use VsPoint\KbAdaa\Enum\TransactionType;
use VsPoint\KbAdaa\KbAdaaClient;

final class SerializerRoundtripTest extends TestCase
{
    private SerializerInterface $serializer;

    protected function setUp(): void
    {
        $this->serializer = KbAdaaClient::createSerializer();
    }

    public function testAccountDeserialization(): void
    {
        $json = <<<JSON
        {
            "accountId": "Q1oxMzAxMDAwOTAxMTQ3NzcxODAwMjI3OkNaSw",
            "iban": "CZ1301000901147771800227",
            "currency": "CZK",
            "nameI18N": "Běžný účet",
            "productI18N": "MůjÚčet PLUS"
        }
        JSON;

        $account = $this->serializer->deserialize($json, Account::class, 'json');
        self::assertInstanceOf(Account::class, $account);

        self::assertSame('CZ1301000901147771800227', $account->iban);
        self::assertNotNull($account->currency);
        self::assertSame('CZK', $account->currency->getCurrencyCode());
    }

    public function testBalanceDeserializationWithEnumsAndDecimals(): void
    {
        $json = <<<JSON
        {
            "type": "CLOSING_AVAILABLE",
            "creditDebitIndicator": "CREDIT",
            "amount": {"value": 85061.41, "currency": "CZK"},
            "validAt": "2022-06-16T11:07:03.156Z",
            "creditLine": {"value": 0.0, "currency": "CZK"}
        }
        JSON;

        $balance = $this->serializer->deserialize($json, Balance::class, 'json');
        self::assertInstanceOf(Balance::class, $balance);

        self::assertSame(BalanceType::ClosingAvailable, $balance->type);
        self::assertSame(CreditDebitIndicator::Credit, $balance->creditDebitIndicator);
        self::assertNotNull($balance->amount);
        self::assertInstanceOf(BigDecimal::class, $balance->amount->value);
        self::assertSame('85061.41', (string) $balance->amount->value);
        self::assertNotNull($balance->amount->currency);
        self::assertSame('CZK', $balance->amount->currency->getCurrencyCode());
    }

    public function testTransactionListDeserialization(): void
    {
        $json = <<<JSON
        {
            "content": [{
                "lastUpdated": "2022-06-16T11:10:00.336259Z",
                "accountType": "KB",
                "entryReference": "120-20210222 T02AR0H7AB803",
                "iban": "CZ0301000001158830140287",
                "creditDebitIndicator": "CREDIT",
                "transactionType": "DOMESTIC",
                "bankTransactionCode": {"code": "10000107000", "issuer": "CBA"},
                "amount": {"value": 4000.0, "currency": "CZK"},
                "bookingDate": "2021-02-23",
                "valueDate": "2021-02-23",
                "instructed": {"value": 4000.0, "currency": "CZK"},
                "status": "BOOK",
                "counterParty": {
                    "iban": "CZ2962106701002201598706",
                    "name": "KATERINA NOVAKOVA",
                    "accountNo": "6701002201598706",
                    "bankBic": "BREXCZPPXXX",
                    "bankCode": "6210"
                },
                "references": {
                    "accountServicer": "311892adb7f2b601",
                    "receiver": "PLATBA",
                    "myDescription": "Platba za dárek"
                }
            }],
            "totalPages": 1,
            "pageNumber": 0,
            "pageSize": 100,
            "numberOfElements": 1,
            "first": true,
            "last": true,
            "empty": false
        }
        JSON;

        $page = $this->serializer->deserialize($json, TransactionListResponse::class, 'json');
        self::assertInstanceOf(TransactionListResponse::class, $page);

        self::assertCount(1, $page->content);
        $tx = $page->content[0];
        self::assertInstanceOf(Transaction::class, $tx);

        self::assertSame(TransactionStatus::Booked, $tx->status);
        self::assertSame(TransactionType::Domestic, $tx->transactionType);
        self::assertSame(CreditDebitIndicator::Credit, $tx->creditDebitIndicator);
        self::assertNotNull($tx->references);
        self::assertSame('311892adb7f2b601', $tx->references->accountServicer);
        self::assertNotNull($tx->counterParty);
        self::assertSame('KATERINA NOVAKOVA', $tx->counterParty->name);
        self::assertSame('2021-02-23', (string) $tx->bookingDate);
    }

    public function testEmptyPendingTransactionWithBlockedStatus(): void
    {
        $json = <<<JSON
        {
            "content": [{
                "status": "PDNG",
                "transactionType": "CARD",
                "creditDebitIndicator": "DEBIT",
                "amount": {"value": 250.00, "currency": "CZK"}
            }],
            "totalPages": 1,
            "pageNumber": 0,
            "pageSize": 100,
            "numberOfElements": 1,
            "first": true,
            "last": true,
            "empty": false
        }
        JSON;

        $page = $this->serializer->deserialize($json, TransactionListResponse::class, 'json');
        self::assertInstanceOf(TransactionListResponse::class, $page);
        self::assertSame(TransactionStatus::Pending, $page->content[0]->status);
        self::assertSame(TransactionType::Card, $page->content[0]->transactionType);
    }
}
