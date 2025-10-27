<?php

declare(strict_types=1);

namespace Trac\HashId;

use GMP;

/**
 * Ultra high-performance HashId implementation
 * Optimized for maximum speed using string operations and caching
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
    private int $alphabetLen;
    private int $sepsLen;
    private int $guardsLen;

    // Cache for shuffled alphabets to avoid repeated shuffling
    private array $shuffleCache = [];

    public function __construct(
        string $salt = '',
        int $minHashLength = 0,
        string $alphabet = self::DEFAULT_ALPHABET
    ) {
        $this->salt = $salt;
        $this->minHashLength = max(0, $minHashLength);

        // Fast unique character filter using array
        $chars = [];
        $len = strlen($alphabet);
        for ($i = 0; $i < $len; $i++) {
            $chars[$alphabet[$i]] = true;
        }
        $uniqueAlphabet = implode('', array_keys($chars));

        if (strlen($uniqueAlphabet) < self::MIN_ALPHABET_LENGTH) {
            throw new \InvalidArgumentException(
                sprintf('Alphabet must contain at least %d unique characters', self::MIN_ALPHABET_LENGTH)
            );
        }

        // Separate seps from alphabet using string operations
        $seps = '';
        $alphabetNew = '';
        $sepsChars = self::DEFAULT_SEPS;
        $sepsLen = strlen($sepsChars);

        for ($i = 0, $len = strlen($uniqueAlphabet); $i < $len; $i++) {
            $char = $uniqueAlphabet[$i];
            $isSep = false;
            for ($j = 0; $j < $sepsLen; $j++) {
                if ($char === $sepsChars[$j]) {
                    $seps .= $char;
                    $isSep = true;
                    break;
                }
            }
            if (!$isSep) {
                $alphabetNew .= $char;
            }
        }

        $alphabet = $alphabetNew;

        if ($seps === '') {
            throw new \InvalidArgumentException('Invalid alphabet configuration');
        }

        // Shuffle seps
        $seps = $this->shuffle($seps, $this->salt);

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
        $alphabet = $this->shuffle($alphabet, $this->salt);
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
        $this->alphabetLen = strlen($this->alphabet);
        $this->sepsLen = strlen($this->seps);
        $this->guardsLen = strlen($this->guards);
    }

    public function encode(int|array|string ...$numbers): string
    {
        if (empty($numbers)) {
            return '';
        }

        // Flatten and validate
        $nums = [];
        foreach ($numbers as $num) {
            if (is_array($num)) {
                foreach ($num as $n) {
                    $val = (int) $n;
                    if ($val < 0) return '';
                    $nums[] = $val;
                }
            } else {
                $val = (int) $num;
                if ($val < 0) return '';
                $nums[] = $val;
            }
        }

        return $this->_encode($nums);
    }

    private function _encode(array $numbers): string
    {
        $alphabet = $this->alphabet;
        $numCount = count($numbers);
        $hashInt = 0;

        foreach ($numbers as $i => $num) {
            $hashInt += $num % ($i + 100);
        }

        $lottery = $alphabet[$hashInt % $this->alphabetLen];
        $ret = $lottery;

        foreach ($numbers as $i => $num) {
            $buffer = $lottery . $this->salt . $alphabet;
            $alphabet = $this->shuffle($alphabet, substr($buffer, 0, $this->alphabetLen));
            $last = $this->hash($num, $alphabet);
            $ret .= $last;

            if ($i < $numCount - 1) {
                $num %= ord($last[0]) + $i;
                $ret .= $this->seps[$num % $this->sepsLen];
            }
        }

        if (strlen($ret) < $this->minHashLength) {
            $ret = $this->ensureLength($ret, $alphabet, $numbers);
        }

        return $ret;
    }

    public function decode(string $hash): array
    {
        if ($hash === '') {
            return [];
        }

        return $this->_decode($hash, $this->alphabet);
    }

    private function _decode(string $hash, string $alphabet): array
    {
        $parts = $this->breakdown($hash);
        if ($parts === null) {
            return [];
        }

        [$hashBreakdown, $lottery] = $parts;
        $ret = [];

        foreach ($hashBreakdown as $subHash) {
            $buffer = $lottery . $this->salt . $alphabet;
            $alphabet = $this->shuffle($alphabet, substr($buffer, 0, $this->alphabetLen));
            $num = $this->unhash($subHash, $alphabet);

            if ($num === null) {
                return [];
            }

            $ret[] = $num;
        }

        // Verify by re-encoding
        if ($this->_encode($ret) !== $hash) {
            return [];
        }

        return $ret;
    }

    public function encodeHex(string $hex): string
    {
        $hex = ltrim($hex, '0');
        if ($hex === '' || !ctype_xdigit($hex)) {
            return '';
        }

        $numbers = [];
        for ($i = 0, $len = strlen($hex); $i < $len; $i += 12) {
            $chunk = substr($hex, $i, 12);
            $numbers[] = gmp_intval(gmp_init('1' . $chunk, 16));
        }

        return $this->_encode($numbers);
    }

    public function decodeHex(string $hash): string
    {
        $numbers = $this->decode($hash);
        if (empty($numbers)) {
            return '';
        }

        $hex = '';
        foreach ($numbers as $num) {
            $hex .= substr(gmp_strval(gmp_init($num), 16), 1);
        }

        return $hex;
    }

    /**
     * Optimized shuffle working directly on strings with caching
     */
    private function shuffle(string $alphabet, string $salt): string
    {
        if ($salt === '') {
            return $alphabet;
        }

        // Check cache first
        $cacheKey = $alphabet . '|' . $salt;
        if (isset($this->shuffleCache[$cacheKey])) {
            return $this->shuffleCache[$cacheKey];
        }

        $saltLen = strlen($salt);
        $alphabetLen = strlen($alphabet);

        if ($alphabetLen === 0) {
            return '';
        }

        // Work on string directly using swaps
        $p = 0;
        for ($i = $alphabetLen - 1, $v = 0; $i > 0; $i--, $v++) {
            $v %= $saltLen;
            $int = ord($salt[$v]);
            $p += $int;
            $j = ($int + $v + $p) % $i;

            // Swap characters at positions $j and $i
            $temp = $alphabet[$j];
            $alphabet[$j] = $alphabet[$i];
            $alphabet[$i] = $temp;
        }

        // Cache result
        $this->shuffleCache[$cacheKey] = $alphabet;

        return $alphabet;
    }

    /**
     * Convert number to hash - optimized
     */
    private function hash(int $input, string $alphabet): string
    {
        $hash = '';
        $alphabetLen = strlen($alphabet);

        do {
            $hash = $alphabet[$input % $alphabetLen] . $hash;
            $input = (int)($input / $alphabetLen);
        } while ($input > 0);

        return $hash;
    }

    /**
     * Convert hash back to number - optimized
     */
    private function unhash(string $input, string $alphabet): ?int
    {
        $num = 0;
        $alphabetLen = strlen($alphabet);

        for ($i = 0, $len = strlen($input); $i < $len; $i++) {
            $pos = strpos($alphabet, $input[$i]);
            if ($pos === false) {
                return null;
            }
            $num = $num * $alphabetLen + $pos;
        }

        return $num;
    }

    private function breakdown(string $hash): ?array
    {
        $guardPositions = [];

        for ($i = 0; $i < $this->guardsLen; $i++) {
            $pos = strpos($hash, $this->guards[$i]);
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
                    $lastGuardPos = end($guardPositions);
                    $hashBreakdown = substr($hash, 1, $lastGuardPos - 1);
                } else {
                    $hashBreakdown = substr($hash, 1);
                }
            } else {
                if (count($guardPositions) > 1) {
                    $nextGuardPos = $guardPositions[1];
                    $hashBreakdown = substr($hash, $guardPos + 1, $nextGuardPos - $guardPos - 1);
                } else {
                    $hashBreakdown = substr($hash, 0, $guardPos);
                }
            }
        }

        if ($hashBreakdown === '' || $hashBreakdown === false) {
            return null;
        }

        $lottery = $hashBreakdown[0];
        $hashBreakdown = substr($hashBreakdown, 1);

        // Split by separators using simple loop instead of preg_split
        $parts = [];
        $current = '';
        for ($i = 0, $len = strlen($hashBreakdown); $i < $len; $i++) {
            $char = $hashBreakdown[$i];
            if (strpos($this->seps, $char) !== false) {
                if ($current !== '') {
                    $parts[] = $current;
                    $current = '';
                }
            } else {
                $current .= $char;
            }
        }
        if ($current !== '') {
            $parts[] = $current;
        }

        return [$parts, $lottery];
    }

    private function ensureLength(string $hash, string $alphabet, array $numbers): string
    {
        $hashLen = strlen($hash);
        $alphabetLen = strlen($alphabet);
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

        $halfLen = (int)($alphabetLen / 2);

        while ($hashLen < $this->minHashLength) {
            $alphabet = $this->shuffle($alphabet, $alphabet);
            $hash = substr($alphabet, $halfLen) . $hash . substr($alphabet, 0, $halfLen);

            $excess = strlen($hash) - $this->minHashLength;
            if ($excess > 0) {
                $hash = substr($hash, (int)($excess / 2), $this->minHashLength);
            }

            $hashLen = strlen($hash);
        }

        return $hash;
    }
}
