<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

use App\Models\User;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Pastikan roles wujud untuk spatie
        $this->seed(\Database\Seeders\RoleSeeder::class);

        // Elak stateful/session kacau token test
        config(['sanctum.stateful' => []]);
        config(['session.driver' => 'array']);
    }

    #[Test]
    public function user_can_register(): void
    {
        $res = $this->postJson('/api/v1/register', [
            'name' => 'New User',
            'email' => 'newuser@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $res->assertStatus(201)
            ->assertJsonStructure(['message', 'token', 'user']);

        $this->assertDatabaseHas('users', [
            'email' => 'newuser@test.com',
        ]);
    }

    #[Test]
    public function user_can_login(): void
    {
        $user = User::create([
            'name' => 'Login User',
            'email' => 'login@test.com',
            'password' => Hash::make('password123'),
        ]);
        $user->assignRole('employee');

        $res = $this->postJson('/api/v1/login', [
            'email' => 'login@test.com',
            'password' => 'password123',
        ]);

        $res->assertStatus(200)
            ->assertJsonStructure(['token']);

        $this->assertNotEmpty($res->json('token'));
    }

    #[Test]
    public function user_can_logout(): void
    {
        $user = User::create([
            'name' => 'Logout User',
            'email' => 'logout@test.com',
            'password' => Hash::make('password123'),
        ]);
        $user->assignRole('employee');

        // login -> dapat token
        $login = $this->postJson('/api/v1/login', [
            'email' => 'logout@test.com',
            'password' => 'password123',
        ])->assertStatus(200);

        $token = (string) $login->json('token');
        $this->assertNotEmpty($token);

        // Confirm token record wujud dalam DB (sebelum logout)
        $this->assertGreaterThan(0, $user->tokens()->count());

        // logout
        $this->withHeaders([
            'Authorization' => "Bearer {$token}",
            'Accept' => 'application/json',
        ])->postJson('/api/v1/logout')
          ->assertStatus(200);

        // ✅ Ini yang penting: token dah kena revoke/delete dalam DB
        $user->refresh();
        $this->assertSame(0, $user->tokens()->count());
    }
}