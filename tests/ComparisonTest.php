<?php

declare(strict_types=1);

namespace Trac\HashId\Tests;

use PHPUnit\Framework\TestCase;
use Hashids\Hashids;
use Trac\HashId\HashId;

/**
 * Test that verifies our implementation produces IDENTICAL output to original Hashids
 */
final class ComparisonTest extends TestCase
{
    public function testBasicCompatibility(): void
    {
        $original = new Hashids();
        $trac = new HashId();

        $testNumbers = [
            [1],
            [1, 2, 3],
            [123],
            [12345],
            [1, 2, 3, 4, 5],
            [100, 200, 300],
            [999999],
        ];

        foreach ($testNumbers as $numbers) {
            $origEncoded = $original->encode(...$numbers);
            $tracEncoded = $trac->encode(...$numbers);

            $this->assertSame($origEncoded, $tracEncoded,
                'Failed for: [' . implode(',', $numbers) . ']');

            $origDecoded = $original->decode($origEncoded);
            $tracDecoded = $trac->decode($tracEncoded);

            $this->assertSame($origDecoded, $tracDecoded);
            $this->assertSame($numbers, $tracDecoded);
        }
    }

    public function testWithSalt(): void
    {
        $salts = ['', 'this is my salt', 'test123', 'a', 'very long salt string here'];

        foreach ($salts as $salt) {
            $original = new Hashids($salt);
            $trac = new HashId($salt);

            for ($i = 1; $i <= 100; $i++) {
                $origEncoded = $original->encode($i);
                $tracEncoded = $trac->encode($i);

                $this->assertSame($origEncoded, $tracEncoded,
                    "Failed for $i with salt '$salt'");
            }
        }
    }

    public function testWithMinLength(): void
    {
        $minLengths = [0, 8, 16, 32];

        foreach ($minLengths as $minLen) {
            $original = new Hashids('', $minLen);
            $trac = new HashId('', $minLen);

            $testNumbers = [[1], [1, 2, 3], [100], [12345, 67890]];

            foreach ($testNumbers as $numbers) {
                $origEncoded = $original->encode(...$numbers);
                $tracEncoded = $trac->encode(...$numbers);

                $this->assertSame($origEncoded, $tracEncoded,
                    'Failed for [' . implode(',', $numbers) . '] with minLen=' . $minLen);

                $this->assertGreaterThanOrEqual($minLen, strlen($tracEncoded));

                $origDecoded = $original->decode($origEncoded);
                $tracDecoded = $trac->decode($tracEncoded);

                $this->assertSame($origDecoded, $tracDecoded);
            }
        }
    }

    public function testWithCustomAlphabet(): void
    {
        $alphabets = [
            'abcdefghijklmnopqrstuvwxyz',
            'ABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890',
            '0123456789abcdef',
        ];

        foreach ($alphabets as $alphabet) {
            $original = new Hashids('', 0, $alphabet);
            $trac = new HashId('', 0, $alphabet);

            for ($i = 1; $i <= 50; $i++) {
                $origEncoded = $original->encode($i);
                $tracEncoded = $trac->encode($i);

                $this->assertSame($origEncoded, $tracEncoded,
                    "Failed for $i with custom alphabet");

                $origDecoded = $original->decode($origEncoded);
                $tracDecoded = $trac->decode($tracEncoded);

                $this->assertSame($origDecoded, $tracDecoded);
            }
        }
    }

    public function testHexEncoding(): void
    {
        $original = new Hashids();
        $trac = new HashId();

        $hexStrings = [
            '507f1f77bcf86cd799439011',
            'DEADBEEF',
            '123456789abcdef',
            'aabbccddeeff00112233',
        ];

        foreach ($hexStrings as $hex) {
            $origEncoded = $original->encodeHex(strtolower($hex));
            $tracEncoded = $trac->encodeHex(strtolower($hex));

            $this->assertSame($origEncoded, $tracEncoded,
                "Failed for hex: $hex");

            $origDecoded = $original->decodeHex($origEncoded);
            $tracDecoded = $trac->decodeHex($tracEncoded);

            $this->assertSame($origDecoded, $tracDecoded);
        }
    }

    public function testLargeNumbers(): void
    {
        $original = new Hashids();
        $trac = new HashId();

        $largeNumbers = [
            [PHP_INT_MAX - 1],
            [1000000, 2000000, 3000000],
            [999999999, 888888888],
        ];

        foreach ($largeNumbers as $numbers) {
            $origEncoded = $original->encode(...$numbers);
            $tracEncoded = $trac->encode(...$numbers);

            $this->assertSame($origEncoded, $tracEncoded,
                'Failed for large numbers: [' . implode(',', $numbers) . ']');

            $origDecoded = $original->decode($origEncoded);
            $tracDecoded = $trac->decode($tracEncoded);

            $this->assertSame($origDecoded, $tracDecoded);
        }
    }

    public function testEdgeCases(): void
    {
        $original = new Hashids();
        $trac = new HashId();

        // Empty
        $this->assertSame($original->encode(), $trac->encode());
        $this->assertSame($original->decode(''), $trac->decode(''));

        // Invalid decode
        $this->assertSame($original->decode('invalid!!!'), $trac->decode('invalid!!!'));

        // Identical numbers
        $origEncoded = $original->encode(5, 5, 5);
        $tracEncoded = $trac->encode(5, 5, 5);
        $this->assertSame($origEncoded, $tracEncoded);

        // Series
        $origEncoded = $original->encode(1, 2, 3, 4, 5, 6, 7, 8, 9, 10);
        $tracEncoded = $trac->encode(1, 2, 3, 4, 5, 6, 7, 8, 9, 10);
        $this->assertSame($origEncoded, $tracEncoded);
    }

    public function testExtensiveRandomData(): void
    {
        $original = new Hashids('random-salt-test');
        $trac = new HashId('random-salt-test');

        // Test 500 random combinations
        for ($i = 0; $i < 500; $i++) {
            $count = rand(1, 5);
            $numbers = [];
            for ($j = 0; $j < $count; $j++) {
                $numbers[] = rand(1, 100000);
            }

            $origEncoded = $original->encode(...$numbers);
            $tracEncoded = $trac->encode(...$numbers);

            $this->assertSame($origEncoded, $tracEncoded,
                'Failed for random: [' . implode(',', $numbers) . ']');

            $origDecoded = $original->decode($origEncoded);
            $tracDecoded = $trac->decode($tracEncoded);

            $this->assertSame($origDecoded, $tracDecoded);
            $this->assertSame($numbers, $tracDecoded);
        }
    }
}
