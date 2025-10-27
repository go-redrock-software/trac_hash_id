<?php

declare(strict_types=1);

namespace Trac\HashId\Tests;

use PHPUnit\Framework\TestCase;
use Trac\HashId\HashId;

final class HashIdTest extends TestCase
{
    public function testBasicEncode(): void
    {
        $hashids = new HashId();
        $encoded = $hashids->encode(1);

        $this->assertNotEmpty($encoded);
        $this->assertIsString($encoded);
    }

    public function testBasicDecode(): void
    {
        $hashids = new HashId();
        $encoded = $hashids->encode(1);
        $decoded = $hashids->decode($encoded);

        $this->assertSame([1], $decoded);
    }

    public function testMultipleNumbers(): void
    {
        $hashids = new HashId();
        $encoded = $hashids->encode(1, 2, 3);
        $decoded = $hashids->decode($encoded);

        $this->assertSame([1, 2, 3], $decoded);
    }

    public function testArrayInput(): void
    {
        $hashids = new HashId();
        $encoded = $hashids->encode([1, 2, 3]);
        $decoded = $hashids->decode($encoded);

        $this->assertSame([1, 2, 3], $decoded);
    }

    public function testWithSalt(): void
    {
        $hashids1 = new HashId('this is my salt');
        $hashids2 = new HashId('this is my salt');
        $hashids3 = new HashId('different salt');

        $encoded1 = $hashids1->encode(1, 2, 3);
        $encoded2 = $hashids2->encode(1, 2, 3);
        $encoded3 = $hashids3->encode(1, 2, 3);

        $this->assertSame($encoded1, $encoded2);
        $this->assertNotSame($encoded1, $encoded3);
    }

    public function testMinimumLength(): void
    {
        $hashids = new HashId('', 10);
        $encoded = $hashids->encode(1);

        $this->assertGreaterThanOrEqual(10, strlen($encoded));

        $decoded = $hashids->decode($encoded);
        $this->assertSame([1], $decoded);
    }

    public function testCustomAlphabet(): void
    {
        $hashids = new HashId('', 0, 'abcdefghijklmnopqrstuvwxyz');
        $encoded = $hashids->encode(1, 2, 3);

        $this->assertMatchesRegularExpression('/^[a-z]+$/', $encoded);

        $decoded = $hashids->decode($encoded);
        $this->assertSame([1, 2, 3], $decoded);
    }

    public function testEncodeHex(): void
    {
        $hashids = new HashId();
        $hex = '507f1f77bcf86cd799439011';
        $encoded = $hashids->encodeHex($hex);

        $this->assertNotEmpty($encoded);

        $decoded = $hashids->decodeHex($encoded);
        $this->assertSame($hex, $decoded);
    }

    public function testLargeNumbers(): void
    {
        $hashids = new HashId();
        $numbers = [1000000, 2000000, 3000000];
        $encoded = $hashids->encode($numbers);
        $decoded = $hashids->decode($encoded);

        $this->assertSame($numbers, $decoded);
    }

    public function testEmptyInput(): void
    {
        $hashids = new HashId();
        $encoded = $hashids->encode();

        $this->assertSame('', $encoded);
    }

    public function testInvalidDecode(): void
    {
        $hashids = new HashId();
        $decoded = $hashids->decode('invalid-hash-!@#$');

        $this->assertSame([], $decoded);
    }

    public function testNegativeNumber(): void
    {
        $hashids = new HashId();
        $encoded = $hashids->encode(-1);

        $this->assertSame('', $encoded);
    }

    public function testConsistency(): void
    {
        $hashids = new HashId('test salt');

        for ($i = 0; $i < 100; $i++) {
            $encoded = $hashids->encode($i);
            $decoded = $hashids->decode($encoded);

            $this->assertSame([$i], $decoded);
        }
    }

    public function testDifferentIdenticalNumbers(): void
    {
        $hashids = new HashId();

        $encoded1 = $hashids->encode(5);
        $encoded2 = $hashids->encode(5, 5);
        $encoded3 = $hashids->encode(5, 5, 5);

        // All should be different
        $this->assertNotSame($encoded1, $encoded2);
        $this->assertNotSame($encoded2, $encoded3);
        $this->assertNotSame($encoded1, $encoded3);

        // But decode correctly
        $this->assertSame([5], $hashids->decode($encoded1));
        $this->assertSame([5, 5], $hashids->decode($encoded2));
        $this->assertSame([5, 5, 5], $hashids->decode($encoded3));
    }

    public function testSeries(): void
    {
        $hashids = new HashId();

        $encodedSeries = $hashids->encode(1, 2, 3, 4, 5);
        $encoded1 = $hashids->encode(1);
        $encoded2 = $hashids->encode(2);

        // Series should be different from individual
        $this->assertNotSame($encodedSeries, $encoded1 . $encoded2);

        $decodedSeries = $hashids->decode($encodedSeries);
        $this->assertSame([1, 2, 3, 4, 5], $decodedSeries);
    }

    public function testStringNumbers(): void
    {
        $hashids = new HashId();
        $encoded = $hashids->encode('1', '2', '3');
        $decoded = $hashids->decode($encoded);

        $this->assertSame([1, 2, 3], $decoded);
    }

    public function testMixedInput(): void
    {
        $hashids = new HashId();
        $encoded = $hashids->encode(1, ['2', 3], 4);
        $decoded = $hashids->decode($encoded);

        $this->assertSame([1, 2, 3, 4], $decoded);
    }
}
