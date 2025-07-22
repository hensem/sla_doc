<?php

namespace App\Services;

use Exception;
use GuzzleHttp\Client;

class HttpClientService
{
    protected $client;

    public function __construct()
    {
        $this->client = new Client;

    }

    public function post($url, $payload)
    {
        try {
            $response = $this->client->post($url, [
                'json' => $payload,
            ]);

            return json_decode($response->getBody()->getContents(), true);
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    public function einvoiceCurl($url, $headers, $payload)
    {
        try {

            $options = [
                'headers' => $headers,
                'json' => $payload,
                'verify' => false,
            ];
            $response = $this->client->post($url, $options);

            return $response->getBody()->getContents();

        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    public function einvoiceValidateCurl($url, $headers)
    {
        try {

            $options = [
                'headers' => $headers,
                'verify' => false,
            ];

            $response = $this->client->get($url, $options);

            return $response->getBody()->getContents();

        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
}
