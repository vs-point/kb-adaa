<?php

declare(strict_types=1);

namespace VsPoint\KbAdaa\Tests\Unit\Serializer;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use VsPoint\KbAdaa\DTO\Transaction\Transaction;
use VsPoint\KbAdaa\Enum\TransactionStatus;
use VsPoint\KbAdaa\KbAdaaClient;
use VsPoint\KbAdaa\Serializer\TolerantBackedEnumNormalizer;

/**
 * Regression test for the case where KB returns an enum wire value that is not (yet) listed
 * in our `TransactionStatus` enum — we observed `"PNG"` in sandbox, which is undocumented.
 *
 * The library MUST decode such transactions with `status === null` rather than crash the whole
 * response parsing.
 */
final class TolerantBackedEnumNormalizerTest extends TestCase
{
    public function testUnknownEnumValueDecodesToNull(): void
    {
        $json = '{"status": "PNG"}';

        $tx = KbAdaaClient::createSerializer()->deserialize($json, Transaction::class, 'json');
        self::assertInstanceOf(Transaction::class, $tx);

        self::assertNull($tx->status, 'Unknown wire status must decode to null, not throw.');
    }

    public function testKnownValueStillDecodesCorrectly(): void
    {
        $json = '{"status": "BOOK"}';

        $tx = KbAdaaClient::createSerializer()->deserialize($json, Transaction::class, 'json');
        self::assertInstanceOf(Transaction::class, $tx);

        self::assertSame(TransactionStatus::Booked, $tx->status);
    }

    public function testStrictContextRethrowsOnUnknownValue(): void
    {
        $json = '{"status": "PNG"}';

        $this->expectException(NotNormalizableValueException::class);

        KbAdaaClient::createSerializer()->deserialize(
            $json,
            Transaction::class,
            'json',
            TolerantBackedEnumNormalizer::strictContext(),
        );
    }
}
