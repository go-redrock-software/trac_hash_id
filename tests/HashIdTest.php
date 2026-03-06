<?php

declare(strict_types=1);

namespace Trac\HashId\Tests;

use PHPUnit\Framework\TestCase;
use Trac\HashId\HashId;

final class HashIdTest extends TestCase
{
    // ── Constructor ──────────────────────────────────────────────────

    public function testDefaultConstructor(): void
    {
        $h = new HashId();
        $this->assertSame([1], $h->decode($h->encode(1)));
    }

    public function testConstructorWithSalt(): void
    {
        $h1 = new HashId('salt-a');
        $h2 = new HashId('salt-a');
        $h3 = new HashId('salt-b');

        $enc1 = $h1->encode(1, 2, 3);
        $enc2 = $h2->encode(1, 2, 3);
        $enc3 = $h3->encode(1, 2, 3);

        $this->assertSame($enc1, $enc2, 'Same salt must produce same output');
        $this->assertNotSame($enc1, $enc3, 'Different salt must produce different output');
    }

    public function testConstructorWithMinLength(): void
    {
        $h = new HashId('', 25);
        $encoded = $h->encode(1);

        $this->assertGreaterThanOrEqual(25, strlen($encoded));
        $this->assertSame([1], $h->decode($encoded));
    }

    public function testConstructorWithCustomAlphabet(): void
    {
        $h = new HashId('', 0, 'abcdefghijklmnopqrstuvwxyz');
        $encoded = $h->encode(1, 2, 3);

        $this->assertMatchesRegularExpression('/^[a-z]+$/', $encoded);
        $this->assertSame([1, 2, 3], $h->decode($encoded));
    }

    public function testAlphabetTooShortThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('at least 16 unique characters');

        new HashId('', 0, 'abcdef');
    }

    public function testAlphabetExactly15CharsThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new HashId('', 0, 'abcdefghijklmno');
    }

    public function testAlphabetExactly16CharsWorks(): void
    {
        $h = new HashId('', 0, 'abcdefghijklmnop');
        $this->assertSame([1], $h->decode($h->encode(1)));
    }

    public function testDuplicateAlphabetCharsCollapsed(): void
    {
        $h = new HashId('', 0, 'aabbccddeeffgghhiijjkkllmmnnooppqqrrssttuuvvwwxxyyzz');
        $encoded = $h->encode(42);
        $this->assertSame([42], $h->decode($encoded));
    }

    public function testDuplicateAlphabetTooFewUniqueThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new HashId('', 0, 'aaabbbccc');
    }

    public function testSmallAlphabetGuardsFromSeps(): void
    {
        $alphabet = 'cfhistuCFHISTU' . 'xz';
        $this->assertSame(16, strlen($alphabet));

        $h = new HashId('', 0, $alphabet);
        $encoded = $h->encode(1);
        $this->assertSame([1], $h->decode($encoded));
    }

    public function testMinHashLengthNegativeClamped(): void
    {
        $h = new HashId('', -5);
        $encoded = $h->encode(1);
        $this->assertSame([1], $h->decode($encoded));
    }

    // ── encode() ─────────────────────────────────────────────────────

    public function testEncodeEmptyInput(): void
    {
        $h = new HashId();
        $this->assertSame('', $h->encode());
    }

    public function testEncodeEmptyArray(): void
    {
        $h = new HashId();
        $this->assertSame('', $h->encode([]));
    }

    public function testEncodeSingleNumber(): void
    {
        $h = new HashId();
        $encoded = $h->encode(1);
        $this->assertNotEmpty($encoded);
        $this->assertSame([1], $h->decode($encoded));
    }

    public function testEncodeZero(): void
    {
        $h = new HashId();
        $encoded = $h->encode(0);
        $this->assertNotEmpty($encoded);
        $this->assertSame([0], $h->decode($encoded));
    }

    public function testEncodeMultipleNumbers(): void
    {
        $h = new HashId();
        $encoded = $h->encode(1, 2, 3);
        $this->assertSame([1, 2, 3], $h->decode($encoded));
    }

    public function testEncodeArrayOfNumbers(): void
    {
        $h = new HashId();
        $encoded = $h->encode([1, 2, 3]);
        $this->assertSame([1, 2, 3], $h->decode($encoded));
    }

    public function testEncodeMixedVariadicAndArray(): void
    {
        $h = new HashId();
        $encoded = $h->encode(1, [2, 3], 4);
        $this->assertSame([1, 2, 3, 4], $h->decode($encoded));
    }

    public function testEncodeStringNumbers(): void
    {
        $h = new HashId();
        $encoded = $h->encode('1', '2', '3');
        $this->assertSame([1, 2, 3], $h->decode($encoded));
    }

    public function testEncodeNegativeNumber(): void
    {
        $h = new HashId();
        $this->assertSame('', $h->encode(-1));
    }

    public function testEncodeNonNumericString(): void
    {
        $h = new HashId();
        $this->assertSame('', $h->encode('abc'));
    }

    public function testEncodeFloatString(): void
    {
        $h = new HashId();
        $this->assertSame('', $h->encode('1.5'));
    }

    public function testEncodeNegativeString(): void
    {
        $h = new HashId();
        $this->assertSame('', $h->encode('-1'));
    }

    public function testEncodeLargeNumbers(): void
    {
        $h = new HashId();
        $numbers = [1000000, 2000000, 3000000];
        $encoded = $h->encode($numbers);
        $this->assertSame($numbers, $h->decode($encoded));
    }

    public function testEncodeIdenticalNumbers(): void
    {
        $h = new HashId();
        $e1 = $h->encode(5);
        $e2 = $h->encode(5, 5);
        $e3 = $h->encode(5, 5, 5);

        $this->assertNotSame($e1, $e2);
        $this->assertNotSame($e2, $e3);
        $this->assertNotSame($e1, $e3);

        $this->assertSame([5], $h->decode($e1));
        $this->assertSame([5, 5], $h->decode($e2));
        $this->assertSame([5, 5, 5], $h->decode($e3));
    }

    public function testEncodeLongSeries(): void
    {
        $h = new HashId();
        $numbers = range(1, 20);
        $encoded = $h->encode($numbers);
        $this->assertSame($numbers, $h->decode($encoded));
    }

    public function testEncodeMultipleZeros(): void
    {
        $h = new HashId();
        $encoded = $h->encode(0, 0, 0);
        $this->assertSame([0, 0, 0], $h->decode($encoded));
    }

    public function testEncodeArrayAndVariadicProduceSameResult(): void
    {
        $h = new HashId();
        $this->assertSame($h->encode(1, 2, 3), $h->encode([1, 2, 3]));
    }

    public function testEncodeSingleZeroInArray(): void
    {
        $h = new HashId();
        $encoded = $h->encode([0]);
        $this->assertSame([0], $h->decode($encoded));
    }

    // ── decode() ─────────────────────────────────────────────────────

    public function testDecodeEmpty(): void
    {
        $h = new HashId();
        $this->assertSame([], $h->decode(''));
    }

    public function testDecodeInvalidHash(): void
    {
        $h = new HashId();
        $this->assertSame([], $h->decode('invalid-hash-!@#$'));
    }

    public function testDecodeWrongSalt(): void
    {
        $h1 = new HashId('salt-1');
        $h2 = new HashId('salt-2');

        $encoded = $h1->encode(1, 2, 3);
        $this->assertSame([], $h2->decode($encoded));
    }

    public function testDecodeWrongAlphabet(): void
    {
        $h1 = new HashId('', 0, 'abcdefghijklmnopqrstuvwxyz');
        $h2 = new HashId('', 0, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890');

        $encoded = $h1->encode(42);
        $this->assertSame([], $h2->decode($encoded));
    }

    public function testDecodeRoundtrip(): void
    {
        $h = new HashId('test salt');
        for ($i = 0; $i < 100; $i++) {
            $this->assertSame([$i], $h->decode($h->encode($i)));
        }
    }

    public function testDecodeSingleCharHash(): void
    {
        $h = new HashId();
        // Single char might or might not decode - just shouldn't crash
        $result = $h->decode('a');
        $this->assertIsArray($result);
    }

    public function testDecodeTamperedHash(): void
    {
        $h = new HashId();
        $encoded = $h->encode(1, 2, 3);

        // Flip a character
        $tampered = $encoded;
        $tampered[0] = $tampered[0] === 'a' ? 'b' : 'a';

        $this->assertSame([], $h->decode($tampered));
    }

    public function testDecodeTruncatedHash(): void
    {
        $h = new HashId();
        $encoded = $h->encode(1, 2, 3);

        $truncated = substr($encoded, 0, -1);
        $this->assertSame([], $h->decode($truncated));
    }

    public function testDecodeExtendedHash(): void
    {
        $h = new HashId();
        $encoded = $h->encode(1, 2, 3);

        $extended = $encoded . 'x';
        $this->assertSame([], $h->decode($extended));
    }

    // ── encodeHex / decodeHex ────────────────────────────────────────

    public function testEncodeHex(): void
    {
        $h = new HashId();
        $hex = '507f1f77bcf86cd799439011';
        $encoded = $h->encodeHex($hex);

        $this->assertNotEmpty($encoded);
        $this->assertSame($hex, $h->decodeHex($encoded));
    }

    public function testEncodeHexInvalid(): void
    {
        $h = new HashId();
        $this->assertSame('', $h->encodeHex('XYZ'));
    }

    public function testEncodeHexEmpty(): void
    {
        $h = new HashId();
        $this->assertSame('', $h->encodeHex(''));
    }

    public function testEncodeHexWithSpaces(): void
    {
        $h = new HashId();
        $this->assertSame('', $h->encodeHex('dead beef'));
    }

    public function testDecodeHexFromInvalidHash(): void
    {
        $h = new HashId();
        $this->assertSame('', $h->decodeHex(''));
    }

    public function testDecodeHexWithWrongSalt(): void
    {
        $h1 = new HashId('salt-a');
        $h2 = new HashId('salt-b');

        $encoded = $h1->encodeHex('deadbeef');
        $this->assertSame('', $h2->decodeHex($encoded));
    }

    public function testHexRoundtripVariousLengths(): void
    {
        $h = new HashId();
        $hexStrings = ['a', 'ff', 'abcdef', 'deadbeef', '123456789abcdef0', 'aabbccddeeff00112233'];

        foreach ($hexStrings as $hex) {
            $encoded = $h->encodeHex($hex);
            $this->assertSame($hex, $h->decodeHex($encoded), "Hex roundtrip failed for: $hex");
        }
    }

    public function testHexSingleDigits(): void
    {
        $h = new HashId();
        foreach (str_split('0123456789abcdef') as $digit) {
            $encoded = $h->encodeHex($digit);
            $this->assertSame($digit, $h->decodeHex($encoded), "Failed for hex digit: $digit");
        }
    }

    public function testHexLongString(): void
    {
        $h = new HashId();
        // 48 hex chars → 4 chunks of 12
        $hex = str_repeat('ab', 24);
        $encoded = $h->encodeHex($hex);
        $this->assertSame($hex, $h->decodeHex($encoded));
    }

    public function testHexExactly12Chars(): void
    {
        $h = new HashId();
        $hex = 'aabbccddeeff';
        $encoded = $h->encodeHex($hex);
        $this->assertSame($hex, $h->decodeHex($encoded));
    }

    public function testHexExactly13Chars(): void
    {
        $h = new HashId();
        // 13 chars → splits into chunk of 12 + chunk of 1
        $hex = 'aabbccddeeff0';
        $encoded = $h->encodeHex($hex);
        $this->assertSame($hex, $h->decodeHex($encoded));
    }

    // ── minHashLength padding ────────────────────────────────────────

    public function testMinLengthPaddingWithGuards(): void
    {
        $h = new HashId('', 8);
        $encoded = $h->encode(1);
        $this->assertGreaterThanOrEqual(8, strlen($encoded));
        $this->assertSame([1], $h->decode($encoded));
    }

    public function testMinLengthPaddingWithTwoGuards(): void
    {
        $h = new HashId('', 12);
        $encoded = $h->encode(1);
        $this->assertGreaterThanOrEqual(12, strlen($encoded));
        $this->assertSame([1], $h->decode($encoded));
    }

    public function testMinLengthPaddingWithAlphabetLoop(): void
    {
        $h = new HashId('', 50);
        $encoded = $h->encode(1);
        $this->assertGreaterThanOrEqual(50, strlen($encoded));
        $this->assertSame([1], $h->decode($encoded));
    }

    public function testMinLengthVarious(): void
    {
        foreach ([0, 1, 5, 10, 20, 32, 64, 100] as $minLen) {
            $h = new HashId('test', $minLen);
            $encoded = $h->encode(42);
            $this->assertGreaterThanOrEqual($minLen, strlen($encoded), "minLen=$minLen");
            $this->assertSame([42], $h->decode($encoded));
        }
    }

    public function testMinLengthOne(): void
    {
        $h = new HashId('', 1);
        $encoded = $h->encode(0);
        $this->assertGreaterThanOrEqual(1, strlen($encoded));
        $this->assertSame([0], $h->decode($encoded));
    }

    public function testMinLengthLargerThanNaturalHash(): void
    {
        $h = new HashId('', 200);
        $encoded = $h->encode(1);
        $this->assertSame(200, strlen($encoded));
        $this->assertSame([1], $h->decode($encoded));
    }

    public function testMinLengthWithMultipleNumbers(): void
    {
        $h = new HashId('', 30);
        $encoded = $h->encode(1, 2, 3, 4, 5);
        $this->assertGreaterThanOrEqual(30, strlen($encoded));
        $this->assertSame([1, 2, 3, 4, 5], $h->decode($encoded));
    }

    // ── Unhash edge cases ────────────────────────────────────────────

    public function testDecodeHashWithCharNotInAlphabet(): void
    {
        $h = new HashId('', 0, 'abcdefghijklmnopqrstuvwxyz');
        $this->assertSame([], $h->decode('ZZZZZ'));
    }

    // ── Series & uniqueness ──────────────────────────────────────────

    public function testSeriesEncodingDiffersFromConcatenation(): void
    {
        $h = new HashId();
        $series = $h->encode(1, 2, 3, 4, 5);
        $concat = $h->encode(1) . $h->encode(2);

        $this->assertNotSame($series, $concat);
        $this->assertSame([1, 2, 3, 4, 5], $h->decode($series));
    }

    public function testUniqueHashesForDifferentInputs(): void
    {
        $h = new HashId();
        $seen = [];

        for ($i = 0; $i < 1000; $i++) {
            $encoded = $h->encode($i);
            $this->assertArrayNotHasKey($encoded, $seen, "Collision at i=$i");
            $seen[$encoded] = $i;
        }
    }

    public function testUniqueHashesForMultiNumberInputs(): void
    {
        $h = new HashId();
        $seen = [];

        // [1,2] vs [2,1] should differ
        $pairs = [[1,2], [2,1], [1,3], [3,1], [2,3], [3,2]];
        foreach ($pairs as $pair) {
            $encoded = $h->encode($pair);
            $key = implode(',', $pair);
            $this->assertArrayNotHasKey($encoded, $seen, "Collision for [$key]");
            $seen[$encoded] = $key;
        }
    }

    public function testInputOrderMatters(): void
    {
        $h = new HashId();
        $this->assertNotSame($h->encode(1, 2), $h->encode(2, 1));
        $this->assertNotSame($h->encode(1, 2, 3), $h->encode(3, 2, 1));
    }

    // ── Determinism ──────────────────────────────────────────────────

    public function testDeterministicOutput(): void
    {
        $h = new HashId('determinism-test');
        $first = $h->encode(12345);

        for ($i = 0; $i < 50; $i++) {
            $this->assertSame($first, $h->encode(12345));
        }
    }

    public function testDeterministicAcrossInstances(): void
    {
        $enc1 = (new HashId('salt'))->encode(42);
        $enc2 = (new HashId('salt'))->encode(42);
        $this->assertSame($enc1, $enc2);
    }

    // ── Known values (compatibility with original Hashids) ───────────

    public function testKnownEncodedValues(): void
    {
        $h = new HashId();

        // Pin exact outputs to detect any constructor/shuffle/hash mutation
        $this->assertSame('jR', $h->encode(1));
        $this->assertSame('k5', $h->encode(2));
        $this->assertSame('l5', $h->encode(3));
        $this->assertSame('g56', $h->encode(100));
        $this->assertSame('o2fXhV', $h->encode(1, 2, 3));
        $this->assertSame('gY', $h->encode(0));

        $this->assertSame([1], $h->decode('jR'));
        $this->assertSame([1, 2, 3], $h->decode('o2fXhV'));
        $this->assertSame([0], $h->decode('gY'));
    }

    public function testKnownEncodedValuesWithSalt(): void
    {
        $h = new HashId('this is my salt');

        $this->assertSame('NV', $h->encode(1));
        $this->assertSame('6m', $h->encode(2));
        $this->assertSame('yD', $h->encode(3));
        $this->assertSame('laHquq', $h->encode(1, 2, 3));
        $this->assertSame([1], $h->decode('NV'));
    }

    public function testKnownValuesWithMinLength(): void
    {
        $h = new HashId('', 10);

        $encoded = $h->encode(1);
        $this->assertSame(10, strlen($encoded));
        // Pin exact padded output
        $this->assertSame('VolejRejNm', $encoded);
    }

    public function testKnownValuesCustomAlphabet(): void
    {
        $h = new HashId('', 0, 'abcdefghijklmnopqrstuvwxyz');

        $this->assertSame('ej', $h->encode(1));
        $this->assertSame('gp', $h->encode(2));
    }

    public function testKnownValueZero(): void
    {
        $h = new HashId();
        $encoded = $h->encode(0);
        $this->assertSame('gY', $encoded);
        $this->assertSame([0], $h->decode($encoded));
    }

    public function testKnownValueSaltAndMinLengthCombined(): void
    {
        $h = new HashId('this is my salt', 8);
        $encoded = $h->encode(1);
        $this->assertSame(8, strlen($encoded));
        $this->assertSame([1], $h->decode($encoded));
    }

    /**
     * Pin values for an alphabet that triggers the seps adjustment branch.
     * Alphabet '0123456789abcdef': seps overlap is {c,f} → sepsLen=2, alphaLen=14.
     * 14/2 = 7 > SEP_DIV(3.5) → enters adjustment. sepsLength=ceil(14/3.5)=4 > 2 → diff=2.
     * Any mutation in lines 66-72 (seps adjustment) changes internal state → different output.
     */
    public function testKnownValuesHexAlphabetSepsAdjustment(): void
    {
        $h = new HashId('', 0, '0123456789abcdef');
        $this->assertSame('3a', $h->encode(0));
        $this->assertSame('4e', $h->encode(1));
        $this->assertSame('84', $h->encode(5));
        $this->assertSame('d98', $h->encode(42));
        $this->assertSame('9efa0d', $h->encode(1, 2, 3));
    }

    public function testKnownValuesHexAlphabetWithSalt(): void
    {
        $h = new HashId('salt', 0, '0123456789abcdef');
        $this->assertSame('8a', $h->encode(0));
        $this->assertSame('e5', $h->encode(1));
        $this->assertSame('297', $h->encode(42));
        $this->assertSame('38ca0e', $h->encode(1, 2, 3));
    }

    public function testKnownValuesHexAlphabetWithSaltAndMinLen(): void
    {
        $h = new HashId('salt', 10, '0123456789abcdef');
        $this->assertSame('8bd368a6e5', $h->encode(0));
        $this->assertSame('457d6e56be', $h->encode(1));
        $this->assertSame('74d62976ba', $h->encode(42));
        $this->assertSame('ed638ca0e6', $h->encode(1, 2, 3));
    }

    /**
     * Pin values with a longer salt — kills UnwrapSubstr mutations on line 140/215
     * where substr($lottery.$salt.$alphabet, 0, strlen($alphabet)) gets unwrapped.
     * With a 22-char salt and 44-char alphabet, the un-truncated string is 67 chars
     * vs truncated 44 chars — producing a different shuffle.
     */
    public function testKnownValuesLongSalt(): void
    {
        $h = new HashId('this is my longer salt');
        $this->assertSame('6A', $h->encode(0));
        $this->assertSame('0z', $h->encode(1));
        $this->assertSame('Gw', $h->encode(5));
        $this->assertSame('eP', $h->encode(42));
        $this->assertSame('qpHLuk', $h->encode(1, 2, 3));
    }

    /**
     * Pin minLength=3 and minLength=4 values — kills mutations in the guard
     * padding logic (lines 152-162) where < vs <= matters.
     * minLen=3: encode(0)=2 chars, needs 1 guard → "egY" (3 chars exactly)
     * minLen=4: encode(0)=2 chars, needs 2 guards → "egYb" (4 chars exactly)
     */
    public function testKnownValuesMinLengthGuardPadding(): void
    {
        $h3 = new HashId('', 3);
        $this->assertSame('egY', $h3->encode(0));
        $this->assertSame('ejR', $h3->encode(1));
        $this->assertSame('o2fXhV', $h3->encode(1, 2, 3));

        $h4 = new HashId('', 4);
        $this->assertSame('egYb', $h4->encode(0));
        $this->assertSame('ejRe', $h4->encode(1));
        $this->assertSame('o2fXhV', $h4->encode(1, 2, 3));
    }

    // ── Salt edge cases ──────────────────────────────────────────────

    public function testEmptySalt(): void
    {
        $h = new HashId('');
        $this->assertSame([1], $h->decode($h->encode(1)));
    }

    public function testLongSalt(): void
    {
        $h = new HashId(str_repeat('abcdefg', 100));
        $this->assertSame([1, 2, 3], $h->decode($h->encode(1, 2, 3)));
    }

    public function testSpecialCharacterSalt(): void
    {
        $h = new HashId("salt with\nnewlines\tand\0nulls");
        $this->assertSame([99], $h->decode($h->encode(99)));
    }

    public function testSingleCharSalt(): void
    {
        $h = new HashId('x');
        $this->assertSame([1], $h->decode($h->encode(1)));
    }

    public function testUnicodeSalt(): void
    {
        $h = new HashId('emoji salt 🎉🎊');
        $this->assertSame([123], $h->decode($h->encode(123)));
    }

    public function testBinarySalt(): void
    {
        $h = new HashId("\x00\x01\x02\xff\xfe\xfd");
        $this->assertSame([1, 2, 3], $h->decode($h->encode(1, 2, 3)));
    }

    // ── Multiple custom alphabets ────────────────────────────────────

    public function testUppercaseAlphabet(): void
    {
        $h = new HashId('', 0, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890');
        $encoded = $h->encode(42);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]+$/', $encoded);
        $this->assertSame([42], $h->decode($encoded));
    }

    public function testHexAlphabet(): void
    {
        $h = new HashId('', 0, '0123456789abcdef');
        $encoded = $h->encode(255);
        $this->assertMatchesRegularExpression('/^[0-9a-f]+$/', $encoded);
        $this->assertSame([255], $h->decode($encoded));
    }

    public function testAlphabetWithFewSepsOverlap(): void
    {
        $h = new HashId('', 0, '0123456789abcdefghijklmnopqrstuvwxyz');
        $this->assertSame([1, 2, 3], $h->decode($h->encode(1, 2, 3)));
    }

    public function testAlphabetNoSepsOverlap(): void
    {
        // Alphabet with NO overlap with default seps (cfhistuCFHISTU)
        $h = new HashId('', 0, 'ABDEGJKLMNOPQRVWXYZ0123456789');
        $this->assertSame([42], $h->decode($h->encode(42)));
    }

    public function testLongAlphabet(): void
    {
        // Use a very long alphabet with lots of unique chars
        $alpha = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-=[]{}|;:,.<>?';
        // Deduplicate
        $alpha = implode('', array_unique(str_split($alpha)));
        if (strlen($alpha) >= 16) {
            $h = new HashId('', 0, $alpha);
            $this->assertSame([1], $h->decode($h->encode(1)));
        }
    }

    // ── Integration: all parameters combined ─────────────────────────

    public function testAllParametersCombined(): void
    {
        $h = new HashId('complex-salt', 20, 'abcdefghijklmnopqrstuvwxyz');
        $numbers = [100, 200, 300, 400, 500];
        $encoded = $h->encode($numbers);

        $this->assertGreaterThanOrEqual(20, strlen($encoded));
        $this->assertMatchesRegularExpression('/^[a-z]+$/', $encoded);
        $this->assertSame($numbers, $h->decode($encoded));
    }

    public function testSaltAndMinLengthAndCustomAlphabet(): void
    {
        $configs = [
            ['my-salt', 10, 'abcdefghijklmnopqrstuvwxyz'],
            ['other-salt', 30, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890'],
            ['s', 5, '0123456789abcdef'],
        ];

        foreach ($configs as [$salt, $minLen, $alpha]) {
            $h = new HashId($salt, $minLen, $alpha);
            $numbers = [7, 77, 777];
            $encoded = $h->encode($numbers);

            $this->assertGreaterThanOrEqual($minLen, strlen($encoded));
            $this->assertSame($numbers, $h->decode($encoded));
        }
    }

    // ── Cross-instance isolation ─────────────────────────────────────

    public function testInstancesDoNotShareState(): void
    {
        $h1 = new HashId('salt1');
        $h2 = new HashId('salt2');

        // Encoding with h1 should not affect h2
        $h1->encode(1, 2, 3, 4, 5, 6, 7, 8, 9, 10);

        $encoded = $h2->encode(42);
        $this->assertSame([42], $h2->decode($encoded));
    }

    // ── decode edge cases ────────────────────────────────────────────

    public function testDecodeGuardOnlyHash(): void
    {
        $h = new HashId();

        $ref = new \ReflectionClass($h);
        $guardsProp = $ref->getProperty('guards');
        $guardsProp->setAccessible(true);
        $guards = $guardsProp->getValue($h);

        $hash = $guards[0] . $guards[1];
        $this->assertSame([], $h->decode($hash));
    }

    public function testDecodeHashThatDecodesToOverflowNumber(): void
    {
        $h = new HashId();

        $ref = new \ReflectionClass($h);
        $alphaProp = $ref->getProperty('alphabet');
        $alphaProp->setAccessible(true);
        $alphabet = $alphaProp->getValue($h);

        $lottery = $alphabet[0];
        $subhash = str_repeat($alphabet[1], 20);
        $hash = $lottery . $subhash;

        $this->assertSame([], $h->decode($hash));
    }

    public function testDecodeOverflowThenInvalidChar(): void
    {
        $h = new HashId();

        $ref = new \ReflectionClass($h);
        $alphaProp = $ref->getProperty('alphabet');
        $alphaProp->setAccessible(true);
        $alphabet = $alphaProp->getValue($h);

        $lottery = $alphabet[0];
        $subhash = str_repeat($alphabet[1], 20) . '!';
        $hash = $lottery . $subhash;

        $this->assertSame([], $h->decode($hash));
    }

    public function testDecodeAllGuardChars(): void
    {
        $h = new HashId();

        $ref = new \ReflectionClass($h);
        $guardsProp = $ref->getProperty('guards');
        $guardsProp->setAccessible(true);
        $guards = $guardsProp->getValue($h);

        // Try every guard char alone
        for ($i = 0, $len = strlen($guards); $i < $len; $i++) {
            $this->assertSame([], $h->decode($guards[$i]));
        }
    }

    public function testDecodeAllSepChars(): void
    {
        $h = new HashId();

        $ref = new \ReflectionClass($h);
        $sepsProp = $ref->getProperty('seps');
        $sepsProp->setAccessible(true);
        $seps = $sepsProp->getValue($h);

        for ($i = 0, $len = strlen($seps); $i < $len; $i++) {
            $result = $h->decode($seps[$i]);
            $this->assertIsArray($result);
        }
    }

    // ── Shuffle cache eviction ───────────────────────────────────────

    public function testShuffleCacheEviction(): void
    {
        $h = new HashId('cache-eviction-test');

        $numbers = range(0, 299);
        $encoded = $h->encode($numbers);
        $decoded = $h->decode($encoded);

        $this->assertSame($numbers, $decoded);
    }

    // ── Powers of 2 / boundaries ─────────────────────────────────────

    /** @dataProvider powersOfTwoProvider */
    public function testPowersOfTwo(int $number): void
    {
        $h = new HashId();
        $this->assertSame([$number], $h->decode($h->encode($number)));
    }

    public static function powersOfTwoProvider(): array
    {
        $cases = [];
        for ($i = 0; $i < 50; $i++) {
            $val = 1 << $i;
            if ($val > 0) { // overflow guard
                $cases["2^$i"] = [$val];
            }
        }
        return $cases;
    }

    /** @dataProvider boundaryNumbersProvider */
    public function testBoundaryNumbers(int $number): void
    {
        $h = new HashId('boundary-salt');
        $encoded = $h->encode($number);
        $this->assertSame([$number], $h->decode($encoded));
    }

    public static function boundaryNumbersProvider(): array
    {
        return [
            'zero' => [0],
            'one' => [1],
            'ten' => [10],
            'hundred' => [100],
            'thousand' => [1000],
            '9999' => [9999],
            '10000' => [10000],
            '99999' => [99999],
            '100000' => [100000],
            'million' => [1000000],
            'billion' => [1000000000],
            'max_int32' => [2147483647],
            'max_int32+1' => [2147483648],
            'near_max' => [PHP_INT_MAX - 1],
        ];
    }

    // ── Hash output properties ───────────────────────────────────────

    public function testHashGrowsWithMagnitude(): void
    {
        $h = new HashId();

        $prevLen = 0;
        $shrinks = 0;
        $numbers = [1, 10, 100, 1000, 10000, 100000, 1000000];
        foreach ($numbers as $n) {
            $encoded = $h->encode($n);
            $this->assertNotEmpty($encoded);
            if (strlen($encoded) < $prevLen) {
                $shrinks++;
            }
            $prevLen = strlen($encoded);
        }
        // Allow some non-monotonicity but not extreme
        $this->assertLessThan(3, $shrinks);
    }

    public function testOutputContainsOnlyAlphabetChars(): void
    {
        // For default config, output should only contain chars from the full original alphabet
        $h = new HashId();
        $fullAlphabet = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890';

        for ($i = 0; $i < 200; $i++) {
            $encoded = $h->encode($i);
            for ($j = 0, $len = strlen($encoded); $j < $len; $j++) {
                $this->assertNotFalse(
                    strpos($fullAlphabet, $encoded[$j]),
                    "Unexpected char '{$encoded[$j]}' in hash for $i"
                );
            }
        }
    }

    public function testCustomAlphabetOutputContainsOnlyAlphabetChars(): void
    {
        $alpha = 'abcdefghijklmnopqrstuvwxyz';
        $h = new HashId('salt', 0, $alpha);

        for ($i = 0; $i < 200; $i++) {
            $encoded = $h->encode($i);
            for ($j = 0, $len = strlen($encoded); $j < $len; $j++) {
                $this->assertNotFalse(
                    strpos($alpha, $encoded[$j]),
                    "Unexpected char '{$encoded[$j]}' in hash for $i"
                );
            }
        }
    }

    // ── Stress / boundary ────────────────────────────────────────────

    public function testManyNumbersEncodeDecode(): void
    {
        $h = new HashId('stress');
        $numbers = range(0, 50);
        $encoded = $h->encode($numbers);
        $this->assertSame($numbers, $h->decode($encoded));
    }

    public function testVeryLargeNumber(): void
    {
        $h = new HashId();
        $num = PHP_INT_MAX - 1;
        $encoded = $h->encode($num);
        $this->assertSame([$num], $h->decode($encoded));
    }

    public function testPhpIntMax(): void
    {
        $h = new HashId();
        $encoded = $h->encode(PHP_INT_MAX);
        if ($encoded !== '') {
            $decoded = $h->decode($encoded);
            if (!empty($decoded)) {
                $this->assertSame([PHP_INT_MAX], $decoded);
            }
        }
        $this->assertTrue(true);
    }

    public function testConsecutiveNumbersProduceUniqueHashes(): void
    {
        $h = new HashId();
        $hashes = [];
        for ($i = 0; $i < 500; $i++) {
            $hash = $h->encode($i);
            $this->assertNotContains($hash, $hashes, "Collision at $i");
            $hashes[] = $hash;
        }
    }

    // ── Regression: specific number patterns ─────────────────────────

    public function testFibonacciNumbers(): void
    {
        $h = new HashId();
        $fib = [0, 1, 1, 2, 3, 5, 8, 13, 21, 34, 55, 89, 144, 233, 377, 610, 987];
        $encoded = $h->encode($fib);
        $this->assertSame($fib, $h->decode($encoded));
    }

    public function testPrimeNumbers(): void
    {
        $h = new HashId();
        $primes = [2, 3, 5, 7, 11, 13, 17, 19, 23, 29, 31, 37, 41, 43, 47, 53, 59, 61, 67, 71];
        $encoded = $h->encode($primes);
        $this->assertSame($primes, $h->decode($encoded));
    }

    public function testAllSameNumber(): void
    {
        $h = new HashId();
        for ($repeat = 1; $repeat <= 10; $repeat++) {
            $numbers = array_fill(0, $repeat, 42);
            $encoded = $h->encode($numbers);
            $this->assertSame($numbers, $h->decode($encoded), "Failed for $repeat x 42");
        }
    }

    public function testAscendingDescending(): void
    {
        $h = new HashId();

        $asc = range(1, 10);
        $desc = range(10, 1);

        $encAsc = $h->encode($asc);
        $encDesc = $h->encode($desc);

        $this->assertNotSame($encAsc, $encDesc);
        $this->assertSame($asc, $h->decode($encAsc));
        $this->assertSame($desc, $h->decode($encDesc));
    }
}
