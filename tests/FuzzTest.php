<?php

declare(strict_types=1);

namespace Trac\HashId\Tests;

use PHPUnit\Framework\TestCase;
use Trac\HashId\HashId;

/**
 * Property-based / fuzz testing for HashId.
 *
 * These tests verify invariants hold across thousands of random inputs
 * rather than testing specific known values. This catches edge cases
 * that hand-written tests miss.
 */
final class FuzzTest extends TestCase
{
    private const ITERATIONS = 500;

    // ── Property: encode/decode roundtrip ─────────────────────────────

    public function testRoundtripRandomSingleNumbers(): void
    {
        $h = new HashId('fuzz-single');

        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $n = mt_rand(0, 10_000_000);
            $encoded = $h->encode($n);
            $this->assertNotEmpty($encoded, "encode($n) returned empty");
            $this->assertSame([$n], $h->decode($encoded), "Roundtrip failed for $n");
        }
    }

    public function testRoundtripRandomMultipleNumbers(): void
    {
        $h = new HashId('fuzz-multi');

        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $count = mt_rand(1, 8);
            $numbers = [];
            for ($j = 0; $j < $count; $j++) {
                $numbers[] = mt_rand(0, 1_000_000);
            }

            $encoded = $h->encode($numbers);
            $this->assertNotEmpty($encoded, 'encode([' . implode(',', $numbers) . ']) returned empty');
            $this->assertSame($numbers, $h->decode($encoded), 'Roundtrip failed for [' . implode(',', $numbers) . ']');
        }
    }

    public function testRoundtripRandomLargeNumbers(): void
    {
        $h = new HashId('fuzz-large');

        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $n = mt_rand(0, 1_000_000_000);
            $encoded = $h->encode($n);
            $this->assertSame([$n], $h->decode($encoded), "Roundtrip failed for large $n");
        }
    }

    // ── Property: no collisions ──────────────────────────────────────

    public function testNoCollisionsSingleNumbers(): void
    {
        $h = new HashId('fuzz-collision');
        $seen = [];

        for ($i = 0; $i < 2000; $i++) {
            $encoded = $h->encode($i);
            if (isset($seen[$encoded])) {
                $this->fail("Collision: encode($i) = '$encoded', same as encode({$seen[$encoded]})");
            }
            $seen[$encoded] = $i;
        }

        $this->assertCount(2000, $seen);
    }

    public function testNoCollisionsRandomPairs(): void
    {
        $h = new HashId('fuzz-pair-collision');
        $seen = [];
        $collisions = 0;

        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $a = mt_rand(0, 10000);
            $b = mt_rand(0, 10000);
            $key = "$a,$b";

            $encoded = $h->encode($a, $b);
            if (isset($seen[$encoded]) && $seen[$encoded] !== $key) {
                $collisions++;
            }
            $seen[$encoded] = $key;
        }

        $this->assertSame(0, $collisions, "$collisions collisions detected");
    }

    // ── Property: output alphabet containment ────────────────────────

    public function testOutputOnlyContainsAlphabetChars(): void
    {
        $fullAlphabet = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890';
        $h = new HashId('fuzz-alphabet');

        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $n = mt_rand(0, 10_000_000);
            $encoded = $h->encode($n);

            for ($j = 0, $len = strlen($encoded); $j < $len; $j++) {
                $this->assertNotFalse(
                    strpos($fullAlphabet, $encoded[$j]),
                    "Unexpected char '{$encoded[$j]}' in encode($n)"
                );
            }
        }
    }

    public function testCustomAlphabetContainment(): void
    {
        $alpha = 'abcdefghijklmnopqrstuvwxyz';
        $h = new HashId('fuzz-custom-alpha', 0, $alpha);

        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $n = mt_rand(0, 10_000_000);
            $encoded = $h->encode($n);

            for ($j = 0, $len = strlen($encoded); $j < $len; $j++) {
                $this->assertNotFalse(
                    strpos($alpha, $encoded[$j]),
                    "Char '{$encoded[$j]}' not in custom alphabet for encode($n)"
                );
            }
        }
    }

    // ── Property: different inputs → different outputs ───────────────

    public function testDifferentInputsDifferentOutputs(): void
    {
        $h = new HashId('fuzz-diff');

        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $a = mt_rand(0, 10_000_000);
            $b = mt_rand(0, 10_000_000);
            if ($a === $b) continue;

            $this->assertNotSame(
                $h->encode($a),
                $h->encode($b),
                "encode($a) === encode($b)"
            );
        }
    }

    public function testOrderMattersRandomPairs(): void
    {
        $h = new HashId('fuzz-order');

        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $a = mt_rand(0, 100000);
            $b = mt_rand(0, 100000);
            if ($a === $b) continue;

            $this->assertNotSame(
                $h->encode($a, $b),
                $h->encode($b, $a),
                "encode($a,$b) === encode($b,$a)"
            );
        }
    }

    // ── Property: different salts → different outputs ────────────────

    public function testRandomSaltsProduceDifferentOutput(): void
    {
        for ($i = 0; $i < 100; $i++) {
            $salt1 = 'salt-' . mt_rand(0, 999999);
            $salt2 = 'salt-' . mt_rand(1000000, 1999999);

            $h1 = new HashId($salt1);
            $h2 = new HashId($salt2);

            $n = mt_rand(1, 100000);
            $this->assertNotSame(
                $h1->encode($n),
                $h2->encode($n),
                "Same output for different salts ('$salt1' vs '$salt2') on $n"
            );
        }
    }

    // ── Property: minHashLength is respected ─────────────────────────

    public function testMinLengthAlwaysRespected(): void
    {
        for ($i = 0; $i < 100; $i++) {
            $minLen = mt_rand(1, 50);
            $h = new HashId('fuzz-minlen', $minLen);

            $n = mt_rand(0, 1_000_000);
            $encoded = $h->encode($n);

            $this->assertGreaterThanOrEqual($minLen, strlen($encoded), "minLen=$minLen failed for $n");
            $this->assertSame([$n], $h->decode($encoded));
        }
    }

    public function testMinLengthWithMultipleNumbers(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $minLen = mt_rand(10, 40);
            $h = new HashId('fuzz-minlen-multi', $minLen);

            $count = mt_rand(1, 5);
            $numbers = [];
            for ($j = 0; $j < $count; $j++) {
                $numbers[] = mt_rand(0, 10000);
            }

            $encoded = $h->encode($numbers);
            $this->assertGreaterThanOrEqual($minLen, strlen($encoded));
            $this->assertSame($numbers, $h->decode($encoded));
        }
    }

    // ── Property: decode rejects garbage ─────────────────────────────

    public function testDecodeRejectsRandomStrings(): void
    {
        $h = new HashId('fuzz-reject');

        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $len = mt_rand(1, 20);
            $garbage = '';
            for ($j = 0; $j < $len; $j++) {
                $garbage .= chr(mt_rand(33, 126)); // printable ASCII
            }

            $decoded = $h->decode($garbage);
            $this->assertIsArray($decoded);

            // If it decoded to something, verify the roundtrip
            if (!empty($decoded)) {
                $reEncoded = $h->encode($decoded);
                $this->assertSame($garbage, $reEncoded, "Decode produced numbers that don't re-encode to original hash");
            }
        }
    }

    public function testDecodeRejectsEmptyAndWhitespace(): void
    {
        $h = new HashId();
        $this->assertSame([], $h->decode(''));
        $this->assertSame([], $h->decode(' '));
        $this->assertSame([], $h->decode("\t"));
        $this->assertSame([], $h->decode("\n"));
        $this->assertSame([], $h->decode('   '));
    }

    // ── Property: hex roundtrip ──────────────────────────────────────

    public function testHexRoundtripRandom(): void
    {
        $h = new HashId('fuzz-hex');

        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $len = mt_rand(1, 32);
            $hex = '';
            for ($j = 0; $j < $len; $j++) {
                $hex .= dechex(mt_rand(0, 15));
            }

            $encoded = $h->encodeHex($hex);
            $this->assertNotEmpty($encoded, "encodeHex('$hex') returned empty");
            $this->assertSame($hex, $h->decodeHex($encoded), "Hex roundtrip failed for '$hex'");
        }
    }

    // ── Fuzz: random config combinations ─────────────────────────────

    public function testRandomConfigCombinations(): void
    {
        $alphabets = [
            'abcdefghijklmnopqrstuvwxyz',
            'ABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890',
            '0123456789abcdef',
            'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890',
        ];

        for ($i = 0; $i < 100; $i++) {
            $salt = 'config-fuzz-' . mt_rand(0, 999999);
            $minLen = mt_rand(0, 20);
            $alpha = $alphabets[mt_rand(0, count($alphabets) - 1)];

            $h = new HashId($salt, $minLen, $alpha);
            $n = mt_rand(0, 100000);

            $encoded = $h->encode($n);
            $this->assertGreaterThanOrEqual($minLen, strlen($encoded));
            $this->assertSame([$n], $h->decode($encoded));
        }
    }

    public function testRandomConfigWithMultipleNumbers(): void
    {
        $alphabets = [
            'abcdefghijklmnopqrstuvwxyz',
            'ABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890',
            'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890',
        ];

        for ($i = 0; $i < 50; $i++) {
            $salt = 'multi-config-' . mt_rand(0, 999999);
            $minLen = mt_rand(0, 15);
            $alpha = $alphabets[mt_rand(0, count($alphabets) - 1)];

            $h = new HashId($salt, $minLen, $alpha);

            $count = mt_rand(1, 5);
            $numbers = [];
            for ($j = 0; $j < $count; $j++) {
                $numbers[] = mt_rand(0, 50000);
            }

            $encoded = $h->encode($numbers);
            $this->assertGreaterThanOrEqual($minLen, strlen($encoded));
            $this->assertSame($numbers, $h->decode($encoded), "Config fuzz failed: salt=$salt minLen=$minLen numbers=[" . implode(',', $numbers) . ']');
        }
    }

    // ── Fuzz: cross-instance decode rejection ────────────────────────

    public function testCrossInstanceDecodeRejection(): void
    {
        $rejected = 0;

        for ($i = 0; $i < 100; $i++) {
            $h1 = new HashId('instance-a-' . $i);
            $h2 = new HashId('instance-b-' . $i);

            $n = mt_rand(1, 100000);
            $encoded = $h1->encode($n);

            $decoded = $h2->decode($encoded);
            if (empty($decoded)) {
                $rejected++;
            } else {
                $this->assertNotSame([$n], $decoded, 'Different salt decoded to same number');
            }
        }

        // Most should be rejected — at minimum half
        $this->assertGreaterThan(50, $rejected, "Only $rejected/100 cross-instance decodes were rejected");
    }

    // ── Fuzz: adjacent number uniqueness ─────────────────────────────

    public function testAdjacentNumbersAlwaysUnique(): void
    {
        $h = new HashId('adjacent');

        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $n = mt_rand(0, 10_000_000);
            $this->assertNotSame(
                $h->encode($n),
                $h->encode($n + 1),
                "encode($n) === encode(" . ($n + 1) . ")"
            );
        }
    }

    // ── Fuzz: subset relationship ────────────────────────────────────

    public function testEncodingSubsetsDiffer(): void
    {
        $h = new HashId('subset');

        for ($i = 0; $i < 100; $i++) {
            $a = mt_rand(0, 10000);
            $b = mt_rand(0, 10000);
            $c = mt_rand(0, 10000);

            $encAB = $h->encode($a, $b);
            $encABC = $h->encode($a, $b, $c);

            $this->assertNotSame($encAB, $encABC);
            $this->assertSame([$a, $b], $h->decode($encAB));
            $this->assertSame([$a, $b, $c], $h->decode($encABC));
        }
    }

    // ── Fuzz: determinism across calls ───────────────────────────────

    public function testDeterminismFuzz(): void
    {
        $h = new HashId('determinism-fuzz');

        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $n = mt_rand(0, 10_000_000);
            $first = $h->encode($n);
            $second = $h->encode($n);
            $this->assertSame($first, $second, "Non-deterministic output for $n");
        }
    }

    // ── Stress: large input counts ───────────────────────────────────

    public function testFiftyNumberRoundtrip(): void
    {
        $h = new HashId('fifty');
        $numbers = [];
        for ($i = 0; $i < 50; $i++) {
            $numbers[] = mt_rand(0, 10000);
        }
        $encoded = $h->encode($numbers);
        $this->assertSame($numbers, $h->decode($encoded));
    }

    public function testHundredNumberRoundtrip(): void
    {
        $h = new HashId('hundred');
        $numbers = [];
        for ($i = 0; $i < 100; $i++) {
            $numbers[] = mt_rand(0, 10000);
        }
        $encoded = $h->encode($numbers);
        $this->assertSame($numbers, $h->decode($encoded));
    }
}
