<?php

/**
 * Usage examples for Trac HashId
 */

require_once __DIR__ . '/vendor/autoload.php';

use Trac\HashId\HashId;

echo "Trac HashId - Usage Examples\n";
echo "=============================\n\n";

// Example 1: Basic usage
echo "Example 1: Basic Encoding/Decoding\n";
echo "-----------------------------------\n";
$hashId = new HashId();

$encoded = $hashId->encode(123);
echo "encode(123) = '$encoded'\n";

$decoded = $hashId->decode($encoded);
echo "decode('$encoded') = [" . implode(', ', $decoded) . "]\n\n";

// Example 2: Multiple numbers
echo "Example 2: Multiple Numbers\n";
echo "----------------------------\n";
$encoded = $hashId->encode(1, 2, 3, 4, 5);
echo "encode(1, 2, 3, 4, 5) = '$encoded'\n";

$decoded = $hashId->decode($encoded);
echo "decode('$encoded') = [" . implode(', ', $decoded) . "]\n\n";

// Example 3: With salt
echo "Example 3: Using a Salt\n";
echo "------------------------\n";
$hashId1 = new HashId('my secret salt');
$hashId2 = new HashId('different salt');

$encoded1 = $hashId1->encode(123);
$encoded2 = $hashId2->encode(123);

echo "With salt 'my secret salt': '$encoded1'\n";
echo "With salt 'different salt': '$encoded2'\n";
echo "Same number, different hashes!\n\n";

// Example 4: Minimum length
echo "Example 4: Minimum Length Padding\n";
echo "-----------------------------------\n";
$hashIdShort = new HashId('', 0);
$hashIdLong = new HashId('', 20);

$short = $hashIdShort->encode(1);
$long = $hashIdLong->encode(1);

echo "Without minimum length: '$short' (length: " . strlen($short) . ")\n";
echo "With minimum length 20: '$long' (length: " . strlen($long) . ")\n\n";

// Example 5: Custom alphabet
echo "Example 5: Custom Alphabet\n";
echo "----------------------------\n";
$hashIdCustom = new HashId('', 0, 'abcdefghijklmnopqrstuvwxyz1234567890');
$encoded = $hashIdCustom->encode(123456);

echo "With lowercase + numbers: '$encoded'\n";
echo "Result only contains: a-z and 0-9\n\n";

// Example 6: Hex encoding (useful for MongoDB ObjectIds)
echo "Example 6: Hex Encoding\n";
echo "------------------------\n";
$hex = '507f1f77bcf86cd799439011';
$encoded = $hashId->encodeHex($hex);
$decoded = $hashId->decodeHex($encoded);

echo "Original hex: $hex\n";
echo "Encoded:      $encoded\n";
echo "Decoded hex:  $decoded\n\n";

// Example 7: Database ID obfuscation
echo "Example 7: Real-world Use Case - Database IDs\n";
echo "-----------------------------------------------\n";
$dbHashId = new HashId('my-app-secret-2025');

echo "Hiding database IDs in URLs:\n";
for ($dbId = 1; $dbId <= 5; $dbId++) {
    $publicId = $dbHashId->encode($dbId);
    echo "  Database ID $dbId -> Public ID: $publicId\n";
}
echo "\n";

// Example 8: Performance comparison
echo "Example 8: Performance Demonstration\n";
echo "-------------------------------------\n";
$iterations = 1000;
$start = microtime(true);

for ($i = 0; $i < $iterations; $i++) {
    $encoded = $hashId->encode($i, $i + 1, $i + 2);
    $hashId->decode($encoded);
}

$duration = microtime(true) - $start;
$perSecond = $iterations / $duration;

echo "Completed $iterations encode+decode operations\n";
printf("Time: %.4f seconds (%.0f ops/sec)\n\n", $duration, $perSecond);

echo "For more examples, see README.md\n";
echo "Run benchmark.php for detailed performance metrics\n";
