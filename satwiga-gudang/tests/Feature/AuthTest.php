<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class AuthTest extends TestCase
{
    use RefreshDatabase;



    /** @test */
    public function user_tidak_dapat_login_dengan_kredensial_yang_salah()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'passwordsalah',
        ]);

        $response->assertStatus(401)
                 ->assertJson([
                     'status' => 'error',
                 ]);
    }

    /** @test */
    public function user_tidak_dapat_login_tanpa_email()
    {
        $response = $this->postJson('/api/login', [
            'email' => '',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['email']);
    }

    /** @test */
    public function user_tidak_dapat_login_tanpa_password()
    {
        $response = $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => '',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['password']);
    }

    /** @test */
    public function user_dapat_logout()
    {
        $user = User::factory()->create();
        $token = $user->createToken('TestToken')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/logout');

        $response->assertStatus(200)
                 ->assertJson([
                     'status' => 'success',
                     'message' => 'Logout berhasil',
                 ]);
    }

    /** @test */
    public function user_dapat_melihat_profil_sendiri()
    {
        $user = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);
        $token = $user->createToken('TestToken')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/me');

        $response->assertStatus(200)
                 ->assertJson([
                     'status' => 'success',
                     'user' => [
                         'name' => 'John Doe',
                         'email' => 'john@example.com',
                     ],
                 ]);
    }

    /** @test */
    public function user_tidak_dapat_akses_tanpa_token()
    {
        $response = $this->getJson('/api/me');

        $response->assertStatus(401);
    }
}