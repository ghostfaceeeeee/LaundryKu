<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        foreach (['/dashboard', '/transactions', '/customers', '/packages'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_login_with_valid_credentials(): void
    {
        $user = User::factory()->create(['role' => 'kasir', 'password' => 'rahasia123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create(['role' => 'kasir', 'password' => 'rahasia123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout(): void
    {
        $user = User::factory()->create(['role' => 'kasir']);

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_dashboard_shows_numbers_from_database(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        \App\Models\Customer::create(['name' => 'A', 'phone' => '0811', 'address' => 'x']);
        \App\Models\Customer::create(['name' => 'B', 'phone' => '0812', 'address' => 'y']);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['customers'] === 2);
    }
}
