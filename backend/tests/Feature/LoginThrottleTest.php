<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginThrottleTest extends TestCase
{
    public function test_login_rate_limiting_triggers_after_multiple_failed_attempts()
    {
        $payload = [
            'idpengguna' => 'invalid_user_' . rand(1000, 9999),
            'password' => 'wrong_password',
        ];

        // 5 failed attempts
        for ($i = 0; $i < 5; $i++) {
            $response = $this->post('/login', $payload);
            $response->assertSessionHasErrors('idpengguna');
        }

        // 6th attempt should be throttled
        $response = $this->post('/login', $payload);
        $response->assertSessionHasErrors('idpengguna');
        
        $errors = session('errors')->get('idpengguna');
        $this->assertNotEmpty($errors);
        $this->assertTrue(
            str_contains($errors[0], 'Too many login attempts') || 
            str_contains($errors[0], 'seconds') ||
            str_contains($errors[0], 'auth.throttle')
        );
    }
}
