<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $connection = $_ENV['DB_CONNECTION'] ?? getenv('DB_CONNECTION');

        if ($connection !== 'sqlite') {
            throw new RuntimeException(
                'Test dihentikan: DB_CONNECTION bukan sqlite. Periksa phpunit.xml agar database pengembangan tidak terhapus.'
            );
        }

        parent::setUp();
    }
}