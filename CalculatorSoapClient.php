<?php

declare(strict_types=1);

final class CalculatorSoapClient
{
    private \SoapClient $client;

    public function __construct(
        string $wsdl = 'http://www.dneonline.com/calculator.asmx?WSDL',
        array $options = []
    ) {
        $defaults = [
            'soap_version' => SOAP_1_1,
            'exceptions' => true,
            'trace' => true,
            'cache_wsdl' => WSDL_CACHE_MEMORY,
        ];

        $this->client = new \SoapClient($wsdl, $options + $defaults);
    }

    public function add(int $a, int $b): int
    {
        $result = $this->client->__soapCall('Add', [[
            'intA' => $a,
            'intB' => $b,
        ]]);

        return (int) $result->AddResult;
    }

    public function subtract(int $a, int $b): int
    {
        $result = $this->client->__soapCall('Subtract', [[
            'intA' => $a,
            'intB' => $b,
        ]]);

        return (int) $result->SubtractResult;
    }

    public function multiply(int $a, int $b): int
    {
        $result = $this->client->__soapCall('Multiply', [[
            'intA' => $a,
            'intB' => $b,
        ]]);

        return (int) $result->MultiplyResult;
    }

    public function divide(int $a, int $b): int
    {
        $result = $this->client->__soapCall('Divide', [[
            'intA' => $a,
            'intB' => $b,
        ]]);

        return (int) $result->DivideResult;
    }
}
