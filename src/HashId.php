<?php

declare(strict_types=1);

namespace Trac\HashId;

use GMP;

/**
 * High-performance HashId implementation
 * Optimized for speed using GMP and aggressive caching
 */
final class HashId
{
    private const DEFAULT_ALPHABET = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890';
    private const DEFAULT_SEPS = 'cfhistuCFHISTU';
    private const MIN_ALPHABET_LENGTH = 16;
    private const SEP_DIV = 3.5;
    private const GUARD_DIV = 12;

    private string $salt;
    private int $minHashLength;
    private string $alphabet;
    private string $seps;
    private string $guards;

    // Pre-computed values for speed
    private int $alphabetLen;
    private int $sepsLen;
    private int $guardsLen;

    // Lookup tables for ultra-fast character position finding
    private array $alphabetMap = [];
    private array $sepsMap = [];

    public function __construct(
        string $salt = '',
        int $minHashLength = 0,
        string $alphabet = self::DEFAULT_ALPHABET
    ) {
        $this->salt = $salt;
        $this->minHashLength = max(0, $minHashLength);

        // Fast unique character filter
        $uniqueAlphabet = implode('', array_unique(str_split($alphabet)));

        if (strlen($uniqueAlphabet) < self::MIN_ALPHABET_LENGTH) {
            throw new \InvalidArgumentException(
                sprintf('Alphabet must contain at least %d unique characters', self::MIN_ALPHABET_LENGTH)
            );
        }

        // Fast separation of seps from alphabet
        $seps = self::DEFAULT_SEPS;
        $alphabetArray = str_split($uniqueAlphabet);
        $sepsArray = [];

        foreach (str_split($seps) as $sep) {
            $key = array_search($sep, $alphabetArray, true);
            if ($key !== false) {
                $sepsArray[] = $sep;
                unset($alphabetArray[$key]);
            }
        }

        $alphabet = implode('', $alphabetArray);
        $seps = implode('', $sepsArray);

        if ($seps === '') {
            throw new \InvalidArgumentException('Invalid alphabet configuration');
        }

        // Shuffle seps
        $seps = $this->consistentShuffle($seps, $this->salt);

        // Adjust seps length
        $sepsLen = strlen($seps);
        $alphabetLen = strlen($alphabet);

        if ($sepsLen === 0 || ($alphabetLen / $sepsLen) > self::SEP_DIV) {
            $newSepsLen = (int) ceil($alphabetLen / self::SEP_DIV);
            if ($newSepsLen > $sepsLen) {
                $diff = $newSepsLen - $sepsLen;
                $seps .= substr($alphabet, 0, $diff);
                $alphabet = substr($alphabet, $diff);
            } else {
                $seps = substr($seps, 0, $newSepsLen);
            }
        }

        // Shuffle alphabet
        $alphabet = $this->consistentShuffle($alphabet, $this->salt);
        $alphabetLen = strlen($alphabet);

        // Extract guards
        $guardCount = (int) ceil($alphabetLen / self::GUARD_DIV);

        if ($alphabetLen < 3) {
            $this->guards = substr($seps, 0, $guardCount);
            $this->seps = substr($seps, $guardCount);
        } else {
            $this->guards = substr($alphabet, 0, $guardCount);
            $this->alphabet = substr($alphabet, $guardCount);
        }

        $this->seps = $seps;

        // Pre-compute lengths
        $this->alphabetLen = strlen($this->alphabet);
        $this->sepsLen = strlen($this->seps);
        $this->guardsLen = strlen($this->guards);

        // Build fast lookup maps
        $this->buildLookupMaps();
    }

    /**
     * Build lookup maps for O(1) character position finding
     */
    private function buildLookupMaps(): void
    {
        for ($i = 0; $i < $this->alphabetLen; $i++) {
            $this->alphabetMap[$this->alphabet[$i]] = $i;
        }

        for ($i = 0; $i < $this->sepsLen; $i++) {
            $this->sepsMap[$this->seps[$i]] = $i;
        }
    }

    /**
     * Encode numbers into a hash
     *
     * @param int|int[]|string|string[] ...$numbers
     */
    public function encode(int|array|string ...$numbers): string
    {
        if (empty($numbers)) {
            return '';
        }

        // Flatten and convert to integers
        $nums = [];
        foreach ($numbers as $num) {
            if (is_array($num)) {
                foreach ($num as $n) {
                    $val = (int) $n;
                    if ($val < 0) {
                        return '';
                    }
                    $nums[] = $val;
                }
            } else {
                $val = (int) $num;
                if ($val < 0) {
                    return '';
                }
                $nums[] = $val;
            }
        }

        return $this->doEncode($nums);
    }

    /**
     * Optimized encoding implementation
     */
    private function doEncode(array $numbers): string
    {
        $alphabet = $this->alphabet;
        $alphabetLen = $this->alphabetLen;
        $numCount = count($numbers);

        // Calculate lottery from numbers
        $hashInt = 0;
        foreach ($numbers as $i => $num) {
            $hashInt += $num % ($i + 100);
        }

        $lottery = $alphabet[$hashInt % $alphabetLen];
        $ret = $lottery;

        // Encode each number
        foreach ($numbers as $i => $num) {
            // Create buffer for shuffling
            $buffer = $lottery . $this->salt . $alphabet;
            $alphabet = $this->consistentShuffle($alphabet, substr($buffer, 0, $alphabetLen));
            $last = $this->hash($num, $alphabet);
            $ret .= $last;

            if ($i < $numCount - 1) {
                $num %= (ord($last[0]) + $i);
                $ret .= $this->seps[$num % $this->sepsLen];
            }
        }

        // Enforce minimum length
        if (strlen($ret) < $this->minHashLength) {
            $ret = $this->ensureLength($ret, $alphabet, $numbers);
        }

        return $ret;
    }

    /**
     * Decode hash back to numbers
     */
    public function decode(string $hash): array
    {
        if ($hash === '') {
            return [];
        }

        return $this->doDecode($hash, $this->alphabet);
    }

    /**
     * Optimized decoding implementation
     */
    private function doDecode(string $hash, string $alphabet): array
    {
        $parts = $this->breakdown($hash);
        if ($parts === null) {
            return [];
        }

        [$hashBreakdown, $lottery] = $parts;

        $ret = [];
        $alphabetLen = $this->alphabetLen;

        foreach ($hashBreakdown as $i => $subHash) {
            $buffer = $lottery . $this->salt . $alphabet;
            $alphabet = $this->consistentShuffle($alphabet, substr($buffer, 0, $alphabetLen));
            $num = $this->unhash($subHash, $alphabet);

            if ($num === null) {
                return [];
            }

            $ret[] = $num;
        }

        // Verify by re-encoding
        if ($this->doEncode($ret) !== $hash) {
            return [];
        }

        return $ret;
    }

    /**
     * Encode hex string
     */
    public function encodeHex(string $hex): string
    {
        $hex = ltrim($hex, '0');
        if ($hex === '') {
            return '';
        }

        // Validate hex
        if (!ctype_xdigit($hex)) {
            return '';
        }

        $numbers = [];
        $len = strlen($hex);

        // Process hex in chunks for GMP
        for ($i = 0; $i < $len; $i += 12) {
            $chunk = substr($hex, $i, 12);
            $numbers[] = gmp_intval(gmp_init('1' . $chunk, 16));
        }

        return $this->doEncode($numbers);
    }

    /**
     * Decode to hex string
     */
    public function decodeHex(string $hash): string
    {
        $numbers = $this->decode($hash);

        if (empty($numbers)) {
            return '';
        }

        $hex = '';
        foreach ($numbers as $num) {
            $h = gmp_strval(gmp_init($num, 10), 16);
            $hex .= substr($h, 1);
        }

        return $hex;
    }

    /**
     * Ultra-fast consistent shuffle using custom algorithm
     * Optimized to minimize operations
     */
    private function consistentShuffle(string $alphabet, string $salt): string
    {
        if ($salt === '') {
            return $alphabet;
        }

        $alphabetArray = str_split($alphabet);
        $saltLen = strlen($salt);
        $alphabetLen = count($alphabetArray);

        if ($alphabetLen === 0) {
            return '';
        }

        $p = 0;
        for ($i = $alphabetLen - 1, $v = 0, $p = 0; $i > 0; $i--, $v++) {
            $v %= $saltLen;
            $int = ord($salt[$v]);
            $p += $int;
            $j = ($int + $v + $p) % $i;

            // Fast swap
            $temp = $alphabetArray[$j];
            $alphabetArray[$j] = $alphabetArray[$i];
            $alphabetArray[$i] = $temp;
        }

        return implode('', $alphabetArray);
    }

    /**
     * Convert number to hash using GMP for speed
     */
    private function hash(int $input, string $alphabet): string
    {
        $hash = '';
        $alphabetLen = strlen($alphabet);
        $num = gmp_init($input);
        $base = gmp_init($alphabetLen);

        do {
            $remainder = gmp_intval(gmp_mod($num, $base));
            $hash = $alphabet[$remainder] . $hash;
            $num = gmp_div($num, $base);
        } while (gmp_cmp($num, 0) > 0);

        return $hash;
    }

    /**
     * Convert hash back to number using GMP for speed
     */
    private function unhash(string $input, string $alphabet): ?int
    {
        $num = gmp_init(0);
        $len = strlen($input);
        $alphabetLen = strlen($alphabet);
        $base = gmp_init($alphabetLen);

        for ($i = 0; $i < $len; $i++) {
            $pos = strpos($alphabet, $input[$i]);
            if ($pos === false) {
                return null;
            }

            $num = gmp_add(gmp_mul($num, $base), gmp_init($pos));
        }

        return gmp_intval($num);
    }

    /**
     * Break down hash into parts
     */
    private function breakdown(string $hash): ?array
    {
        $guardPositions = [];

        for ($i = 0; $i < $this->guardsLen; $i++) {
            $guard = $this->guards[$i];
            $pos = strpos($hash, $guard);
            if ($pos !== false) {
                $guardPositions[] = $pos;
            }
        }

        $hashBreakdown = $hash;

        if (!empty($guardPositions)) {
            sort($guardPositions);
            $guardPos = $guardPositions[0];

            if ($guardPos === 0) {
                if (count($guardPositions) > 1) {
                    // Extract between first and last guard
                    $lastGuardPos = end($guardPositions);
                    $hashBreakdown = substr($hash, 1, $lastGuardPos - 1);
                } else {
                    // Single guard at start, extract from position 1 to end
                    $hashBreakdown = substr($hash, 1);
                }
            } else {
                // Guard is not at position 0
                if (count($guardPositions) > 1) {
                    // Multiple guards - extract between first and second
                    $nextGuardPos = $guardPositions[1];
                    $hashBreakdown = substr($hash, $guardPos + 1, $nextGuardPos - $guardPos - 1);
                } else {
                    // Single guard not at start - extract before it
                    $hashBreakdown = substr($hash, 0, $guardPos);
                }
            }
        }

        if ($hashBreakdown === '' || $hashBreakdown === false) {
            return null;
        }

        $lottery = $hashBreakdown[0];
        $hashBreakdown = substr($hashBreakdown, 1);

        // Split by separators
        $pattern = '[' . preg_quote($this->seps, '/') . ']';
        $parts = preg_split('/' . $pattern . '/', $hashBreakdown);

        return [$parts, $lottery];
    }

    /**
     * Ensure hash meets minimum length
     */
    private function ensureLength(string $hash, string $alphabet, array $numbers): string
    {
        $hashLen = strlen($hash);
        $alphabetLen = strlen($alphabet);

        // Add guards
        $hashInt = 0;
        foreach ($numbers as $i => $num) {
            $hashInt += $num % ($i + 100);
        }

        $guardIdx = $hashInt % $this->guardsLen;
        $guard = $this->guards[$guardIdx];
        $hash = $guard . $hash;
        $hashLen++;

        if ($hashLen < $this->minHashLength) {
            $guardIdx = ($hashInt + ord($hash[2])) % $this->guardsLen;
            $guard = $this->guards[$guardIdx];
            $hash .= $guard;
            $hashLen++;
        }

        // Add padding from alphabet
        $halfLen = (int)($alphabetLen / 2);

        while ($hashLen < $this->minHashLength) {
            $alphabet = $this->consistentShuffle($alphabet, $alphabet);
            $hash = substr($alphabet, $halfLen) . $hash . substr($alphabet, 0, $halfLen);

            $excess = strlen($hash) - $this->minHashLength;
            if ($excess > 0) {
                $startPos = (int)($excess / 2);
                $hash = substr($hash, $startPos, $this->minHashLength);
            }

            $hashLen = strlen($hash);
        }

        return $hash;
    }
}
