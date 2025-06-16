<?php

use PHPUnit\Framework\TestCase;
use GuzzleHttp\Client;

class GuzzleHarness extends TestCase
{
    public static int $port = 8084;
    public static string $host = 'localhost';
    protected $client = null;

    public function setUp(): void
    {
        $this->client = new Client([
            'base_uri' => 'http://' . self::$host. ":" . self::$port,
            'timeout' => 1,
        ]);
    }
}
