<?php

/**
 * Simple benchmark script to demonstrate performance
 *
 * Run with: php benchmark.php
 */

require_once __DIR__ . '/vendor/autoload.php';

use Trac\HashId\HashId;

echo "Trac HashId Performance Benchmark\n";
echo "==================================\n\n";

// Test configuration
$iterations = 10000;

// Single number encoding
echo "Test 1: Single number encoding ($iterations iterations)\n";
$hashId = new HashId();
$start = microtime(true);

for ($i = 0; $i < $iterations; $i++) {
    $hashId->encode($i);
}

$duration = microtime(true) - $start;
$perSecond = $iterations / $duration;

printf("Time: %.4f seconds\n", $duration);
printf("Rate: %s operations/second\n\n", number_format($perSecond, 0));

// Multiple numbers encoding
echo "Test 2: Multiple numbers encoding ($iterations iterations)\n";
$start = microtime(true);

for ($i = 0; $i < $iterations; $i++) {
    $hashId->encode($i, $i + 1, $i + 2);
}

$duration = microtime(true) - $start;
$perSecond = $iterations / $duration;

printf("Time: %.4f seconds\n", $duration);
printf("Rate: %s operations/second\n\n", number_format($perSecond, 0));

// Encoding and decoding
echo "Test 3: Encode + Decode roundtrip ($iterations iterations)\n";
$start = microtime(true);

for ($i = 0; $i < $iterations; $i++) {
    $encoded = $hashId->encode($i, $i + 1, $i + 2);
    $hashId->decode($encoded);
}

$duration = microtime(true) - $start;
$perSecond = $iterations / $duration;

printf("Time: %.4f seconds\n", $duration);
printf("Rate: %s operations/second\n\n", number_format($perSecond, 0));

// With minimum length
echo "Test 4: Encoding with minimum length ($iterations iterations)\n";
$hashIdWithLength = new HashId('', 10);
$start = microtime(true);

for ($i = 0; $i < $iterations; $i++) {
    $hashIdWithLength->encode($i);
}

$duration = microtime(true) - $start;
$perSecond = $iterations / $duration;

printf("Time: %.4f seconds\n", $duration);
printf("Rate: %s operations/second\n\n", number_format($perSecond, 0));

// Large numbers
echo "Test 5: Large numbers ($iterations iterations)\n";
$start = microtime(true);

for ($i = 0; $i < $iterations; $i++) {
    $hashId->encode(1000000 + $i, 2000000 + $i, 3000000 + $i);
}

$duration = microtime(true) - $start;
$perSecond = $iterations / $duration;

printf("Time: %.4f seconds\n", $duration);
printf("Rate: %s operations/second\n\n", number_format($perSecond, 0));

// Hex encoding
echo "Test 6: Hex encoding ($iterations iterations)\n";
$start = microtime(true);

for ($i = 0; $i < $iterations; $i++) {
    $hashId->encodeHex(sprintf('%012x', $i));
}

$duration = microtime(true) - $start;
$perSecond = $iterations / $duration;

printf("Time: %.4f seconds\n", $duration);
printf("Rate: %s operations/second\n\n", number_format($perSecond, 0));

echo "Benchmark complete!\n";
echo "\nNote: These are synthetic benchmarks. Real-world performance\n";
echo "will vary based on hardware, PHP version, and usage patterns.\n";
