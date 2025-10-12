<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Build request payload containing a valid CSRF token and ensure the session
     * has the same token. Use in feature tests to avoid 419 responses.
     *
     * Example:
     * $response = $this->post('/login', $this->csrf([
     *     'email' => 'user@example.com',
     *     'password' => 'password',
     * ]));
     */
    protected function csrf(array $data = []): array
    {
        $token = 'test-token';
        $this->withSession(['_token' => $token]);

        return ['_token' => $token] + $data;
    }
}
