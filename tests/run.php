<?php

declare(strict_types=1);


function run(string $file): void
{
    echo "\n== Running: $file ==\n";
    $code = 0;
    passthru(PHP_BINARY . ' ' . escapeshellarg($file), $code);
    if ($code !== 0) {
        echo "FAILED: $file (exit=$code)\n";
        exit($code);
    }
}

run(__DIR__ . '/ShippingServiceSuccessTest.php');
run(__DIR__ . '/ShippingServiceTimeoutTest.php');

echo "\nAll tests passed.\n";
