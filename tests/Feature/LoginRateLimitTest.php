<?php

namespace Tests\Feature;

use App\Models\Masyarakat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginRateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_web_login_is_rate_limited_after_five_failed_attempts(): void
    {
        Masyarakat::create([
            'nama_lengkap' => 'Pengguna Uji',
            'email' => 'uji@ecolearn.test',
            'password_hash' => Hash::make('password123'),
            'status' => 'aktif',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $response = $this->from(route('login'))
                ->withServerVariables(['REMOTE_ADDR' => '10.10.10.1'])
                ->post(route('login.post'), [
                    'email' => 'uji@ecolearn.test',
                    'password' => 'salah-password',
                ]);

            $response->assertRedirect(route('login'));
            $response->assertSessionHasErrors(['email' => 'Email atau password salah!']);
        }

        $blockedResponse = $this->from(route('login'))
            ->withServerVariables(['REMOTE_ADDR' => '10.10.10.1'])
            ->post(route('login.post'), [
                'email' => 'uji@ecolearn.test',
                'password' => 'password123',
            ]);

        $blockedResponse->assertTooManyRequests();
        $blockedResponse->assertHeader('Retry-After');
        $blockedResponse->assertSee('Terlalu Banyak Percobaan');
    }

    public function test_web_login_rate_limit_blocks_password_spraying_across_emails_from_same_ip(): void
    {
        for ($attempt = 1; $attempt <= 20; $attempt++) {
            $response = $this->from(route('login'))
                ->withServerVariables(['REMOTE_ADDR' => '10.10.10.2'])
                ->post(route('login.post'), [
                    'email' => "user{$attempt}@ecolearn.test",
                    'password' => 'salah-password',
                ]);

            $response->assertRedirect(route('login'));
        }

        $blockedResponse = $this->from(route('login'))
            ->withServerVariables(['REMOTE_ADDR' => '10.10.10.2'])
            ->post(route('login.post'), [
                'email' => 'user21@ecolearn.test',
                'password' => 'salah-password',
            ]);

        $blockedResponse->assertTooManyRequests();
    }

    public function test_web_login_rate_limit_does_not_block_other_ip_addresses(): void
    {
        Masyarakat::create([
            'nama_lengkap' => 'Pengguna Sah',
            'email' => 'sah@ecolearn.test',
            'password_hash' => Hash::make('password123'),
            'status' => 'aktif',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.3'])
                ->post(route('login.post'), [
                    'email' => 'sah@ecolearn.test',
                    'password' => 'salah-password',
                ]);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.3'])
            ->post(route('login.post'), [
                'email' => 'sah@ecolearn.test',
                'password' => 'salah-password',
            ])
            ->assertTooManyRequests();

        $otherIpResponse = $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.4'])
            ->post(route('login.post'), [
                'email' => 'sah@ecolearn.test',
                'password' => 'password123',
            ]);

        $otherIpResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticated('web');
    }

    public function test_api_login_is_rate_limited_after_five_failed_attempts(): void
    {
        Masyarakat::create([
            'nama_lengkap' => 'Pengguna API',
            'email' => 'api@ecolearn.test',
            'password_hash' => Hash::make('password123'),
            'status' => 'aktif',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.5'])
                ->postJson('/api/login', [
                    'email' => 'api@ecolearn.test',
                    'password' => 'salah-password',
                ]);

            $response->assertUnauthorized();
        }

        $blockedResponse = $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.5'])
            ->postJson('/api/login', [
                'email' => 'api@ecolearn.test',
                'password' => 'password123',
            ]);

        $blockedResponse->assertTooManyRequests();
        $blockedResponse->assertJsonStructure(['message']);
    }
}
