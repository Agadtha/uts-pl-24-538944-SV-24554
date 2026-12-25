<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_dibatasi_lima_kali_per_menit(): void
    {
        $data = ['email' => 'a@example.com', 'password' => 'salah'];

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', $data)->assertUnauthorized();
        }

        $this->postJson('/api/login', $data)->assertStatus(429);
    }

    public function test_seeder_menolak_tanpa_password_admin(): void
    {
        config(['app.seed_admin_password' => null]);
        $this->expectException(RuntimeException::class);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_password_baru_merotasi_dan_mencabut_token(): void
    {
        config(['app.seed_admin_password' => Str::random(20)]);
        $this->seed(DatabaseSeeder::class);
        User::first()->createToken('lama');

        $baru = Str::random(20);
        config(['app.seed_admin_password' => $baru]);
        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(Hash::check($baru, User::first()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
