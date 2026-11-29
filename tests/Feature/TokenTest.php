<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\DatabaseTestCase;

class TokenTest extends DatabaseTestCase
{
    public function test_tokens_expire_and_revoke(): void
    {
        $user = User::factory()->create();
        $expired = $user->createToken('expired', ['*'], now()->subMinute())->plainTextToken;
        $this->withToken($expired)->getJson('/api/v1/me')->assertUnauthorized();
        $token = $user->createToken('valid', ['*'], now()->addHour())->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/me')->assertOk();
        $this->withToken($token)->deleteJson('/api/v1/tokens')->assertNoContent();
        $this->assertSame(1, $user->tokens()->count()); // expired token remains until scheduled pruning
    }

    public function test_inactive_token_and_bruteforce_are_blocked(): void
    {
        $user = User::factory()->create(['status' => 'inactive']);
        $token = $user->createToken('inactive')->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/me')->assertForbidden();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/tokens', ['email' => 'bad@example.test', 'password' => 'bad', 'device_name' => 'test'])->assertUnprocessable();
        }
        $this->postJson('/api/v1/tokens', ['email' => 'bad@example.test', 'password' => 'bad', 'device_name' => 'test'])->assertStatus(429);
    }
}
