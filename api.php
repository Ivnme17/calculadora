<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON body']);
    exit;
}

$op = $data['op'] ?? null;
$a = $data['a'] ?? null;
$b = $data['b'] ?? null;

if (!is_string($op) || !in_array($op, ['add', 'subtract', 'multiply', 'divide'], true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid op']);
    exit;
}

if (!is_int($a) && !(is_string($a) && preg_match('/^-?\d+$/', $a))) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid a']);
    exit;
}

if (!is_int($b) && !(is_string($b) && preg_match('/^-?\d+$/', $b))) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid b']);
    exit;
}

$a = (int) $a;
$b = (int) $b;

require __DIR__ . '/CalculatorSoapClient.php';

$client = new CalculatorSoapClient();

try {
    switch ($op) {
        case 'add':
            $result = $client->add($a, $b);
            break;
        case 'subtract':
            $result = $client->subtract($a, $b);
            break;
        case 'multiply':
            $result = $client->multiply($a, $b);
            break;
        case 'divide':
            $result = $client->divide($a, $b);
            break;
    }

    echo json_encode(['ok' => true, 'result' => $result]);
} catch (SoapFault $e) {
    http_response_code(502);
    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage(),
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage(),
    ]);
}
