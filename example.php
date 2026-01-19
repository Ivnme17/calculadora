<?php

declare(strict_types=1);

require __DIR__ . '/CalculatorSoapClient.php';

$client = new CalculatorSoapClient();

try {
    echo 'Add(10, 5) = ' . $client->add(10, 5) . PHP_EOL;
    echo 'Subtract(10, 5) = ' . $client->subtract(10, 5) . PHP_EOL;
    echo 'Multiply(10, 5) = ' . $client->multiply(10, 5) . PHP_EOL;
    echo 'Divide(10, 5) = ' . $client->divide(10, 5) . PHP_EOL;
} catch (SoapFault $e) {
    fwrite(STDERR, 'SOAP error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
