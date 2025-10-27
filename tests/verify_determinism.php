<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Trac\HashId\HashId;

echo "Verifying Shuffle Caching is Safe\n";
echo "==================================\n\n";

// Test 1: Same inputs should produce same outputs
echo "Test 1: Determinism - Same input = Same output\n";
echo "------------------------------------------------\n";

$hashId = new HashId('my-salt');

$results1 = [];
$results2 = [];

for ($i = 1; $i <= 100; $i++) {
    $results1[] = $hashId->encode($i, $i + 1, $i + 2);
}

// Create new instance with same salt
$hashId2 = new HashId('my-salt');

for ($i = 1; $i <= 100; $i++) {
    $results2[] = $hashId2->encode($i, $i + 1, $i + 2);
}

$match = $results1 === $results2;
echo "100 encodes with same salt: " . ($match ? "✓ IDENTICAL" : "✗ DIFFERENT") . "\n\n";

// Test 2: Decode verification
echo "Test 2: Decode Verification\n";
echo "-----------------------------\n";

$testCases = [
    [1],
    [1, 2, 3],
    [100, 200, 300],
    [1, 2, 3, 4, 5, 6, 7, 8, 9, 10],
    [999999, 888888, 777777]
];

$hashId3 = new HashId('test-salt-123');
$allPass = true;

foreach ($testCases as $numbers) {
    $encoded = $hashId3->encode(...$numbers);
    $decoded = $hashId3->decode($encoded);

    if ($decoded !== $numbers) {
        echo "✗ FAILED: " . implode(',', $numbers) . "\n";
        echo "  Encoded: $encoded\n";
        echo "  Decoded: " . implode(',', $decoded) . "\n";
        $allPass = false;
    }
}

if ($allPass) {
    echo "✓ All decode verifications passed\n\n";
}

// Test 3: Multiple encodes of same value
echo "Test 3: Consistency Check - Multiple Encodes\n";
echo "----------------------------------------------\n";

$hashId4 = new HashId('another-salt');
$encoded1 = $hashId4->encode(42);
$encoded2 = $hashId4->encode(42);
$encoded3 = $hashId4->encode(42);

$consistent = ($encoded1 === $encoded2) && ($encoded2 === $encoded3);
echo "encode(42) called 3 times: " . ($consistent ? "✓ IDENTICAL" : "✗ DIFFERENT") . "\n";
echo "  Result: $encoded1\n\n";

// Test 4: Cache behavior with different sequences
echo "Test 4: Cache with Different Sequences\n";
echo "----------------------------------------\n";

$hashId5 = new HashId('cache-test');

// Encode different sequences
$seq1 = $hashId5->encode(1, 2, 3);
$seq2 = $hashId5->encode(4, 5, 6);
$seq3 = $hashId5->encode(1, 2, 3); // Should hit cache

// Decode them all
$dec1 = $hashId5->decode($seq1);
$dec2 = $hashId5->decode($seq2);
$dec3 = $hashId5->decode($seq3);

$test1 = ($dec1 === [1, 2, 3]);
$test2 = ($dec2 === [4, 5, 6]);
$test3 = ($dec3 === [1, 2, 3]);
$test4 = ($seq1 === $seq3); // Same input = same output

echo "Sequence [1,2,3]: " . ($test1 ? "✓" : "✗") . "\n";
echo "Sequence [4,5,6]: " . ($test2 ? "✓" : "✗") . "\n";
echo "Sequence [1,2,3] again: " . ($test3 ? "✓" : "✗") . "\n";
echo "Cached result identical: " . ($test4 ? "✓" : "✗") . "\n\n";

// Test 5: Verify cache doesn't break with different salts
echo "Test 5: Different Salts Produce Different Results\n";
echo "---------------------------------------------------\n";

$hashIdA = new HashId('salt-a');
$hashIdB = new HashId('salt-b');

$encA = $hashIdA->encode(123);
$encB = $hashIdB->encode(123);

$different = ($encA !== $encB);
$decodeA = $hashIdA->decode($encA);
$decodeB = $hashIdB->decode($encB);

echo "Different salts produce different hashes: " . ($different ? "✓" : "✗") . "\n";
echo "  Salt A: $encA -> [" . implode(',', $decodeA) . "]\n";
echo "  Salt B: $encB -> [" . implode(',', $decodeB) . "]\n\n";

// Test 6: Large scale consistency test
echo "Test 6: Large Scale Consistency (1000 iterations)\n";
echo "---------------------------------------------------\n";

$hashId6 = new HashId('large-test');
$firstPass = [];
$allConsistent = true;

// First pass
for ($i = 0; $i < 1000; $i++) {
    $firstPass[$i] = $hashId6->encode($i);
}

// Second pass - should be identical
for ($i = 0; $i < 1000; $i++) {
    $second = $hashId6->encode($i);
    if ($second !== $firstPass[$i]) {
        $allConsistent = false;
        echo "✗ Inconsistency at i=$i\n";
        break;
    }
}

if ($allConsistent) {
    echo "✓ All 1000 iterations consistent\n\n";
}

// Final verdict
echo "=================================\n";
echo "CONCLUSION: Shuffle caching is " .
    ($match && $allPass && $consistent && $allConsistent ? "✓ SAFE" : "✗ UNSAFE") . "\n";
echo "=================================\n";
