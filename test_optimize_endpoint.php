<?php
/**
 * Test Optimization Endpoint
 * Quick test to verify the optimize endpoint is working
 */

echo "<h1>Testing Optimization Endpoint</h1>";

// Test data
$testData = [
    'sheetId' => 52,
    'pieces' => [
        ['pieceId' => 22, 'quantity' => 2]
    ],
    'kerfId' => 21,
    'mode' => 'minimize_wastage'
];

echo "<h2>Test Request Data:</h2>";
echo "<pre>" . json_encode($testData, JSON_PRETTY_PRINT) . "</pre>";

// Make request
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://localhost/sheet-cutting/api/optimize.php');
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($testData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<h2>Response (HTTP $httpCode):</h2>";
echo "<pre>" . json_encode(json_decode($response), JSON_PRETTY_PRINT) . "</pre>";

if ($httpCode === 201) {
    echo "<p style='color: green; font-weight: bold;'>✓ Optimization endpoint is working!</p>";
} else {
    echo "<p style='color: red; font-weight: bold;'>✗ Optimization endpoint returned an error</p>";
}
?>
