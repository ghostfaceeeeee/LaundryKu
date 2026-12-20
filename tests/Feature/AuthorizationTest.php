<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_kasir_cannot_manage_packages_even_by_url(): void
    {
        $kasir = $this->user('kasir');
        $package = Package::create(['name' => 'Reguler', 'price_per_kg' => 7000, 'estimated_days' => 3]);

        $this->actingAs($kasir)->get('/packages/create')->assertForbidden();
        $this->actingAs($kasir)->post('/packages', ['name' => 'X', 'price_per_kg' => 5000, 'estimated_days' => 1])->assertForbidden();
        $this->actingAs($kasir)->delete("/packages/{$package->id}")->assertForbidden();
        $this->actingAs($kasir)->get('/packages')->assertOk();   // boleh melihat
    }

    public function test_kasir_cannot_open_user_management(): void
    {
        $this->actingAs($this->user('kasir'))->get('/users')->assertForbidden();
    }

    public function test_admin_can_manage_packages_and_users(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->get('/packages/create')->assertOk();
        $this->actingAs($admin)->get('/users')->assertOk();

        $this->actingAs($admin)->post('/packages', [
            'name' => 'Kilat', 'price_per_kg' => 15000, 'estimated_days' => 1, 'is_active' => 1,
        ])->assertRedirect('/packages');

        $this->assertDatabaseHas('packages', ['name' => 'Kilat']);
    }

    public function test_only_admin_can_delete_transaction(): void
    {
        $kasir = $this->user('kasir');
        $t = Transaction::create([
            'transaction_code' => 'TRX-TEST-00001',
            'user_id' => $kasir->id,
            'customer_id' => Customer::create(['name' => 'A', 'phone' => '0811', 'address' => 'x'])->id,
            'package_id' => Package::create(['name' => 'Reguler', 'price_per_kg' => 7000, 'estimated_days' => 3])->id,
            'weight' => 2, 'price_per_kg' => 7000, 'total_price' => 14000,
            'service_type' => 'ambil_sendiri', 'payment_method' => 'tunai',
        ]);

        $this->actingAs($kasir)->delete("/transactions/{$t->id}")->assertForbidden();
        $this->assertDatabaseHas('transactions', ['id' => $t->id]);

        $this->actingAs($this->user('admin'))->delete("/transactions/{$t->id}")->assertRedirect('/transactions');
        $this->assertDatabaseMissing('transactions', ['id' => $t->id]);
    }

    public function test_customer_crud(): void
    {
        $kasir = $this->user('kasir');

        $this->actingAs($kasir)->post('/customers', ['name' => '', 'phone' => '', 'address' => ''])
            ->assertSessionHasErrors(['name', 'phone', 'address']);

        $this->actingAs($kasir)->post('/customers', ['name' => 'Budi', 'phone' => '0812', 'address' => 'Jember'])
            ->assertRedirect('/customers');

        $c = Customer::firstOrFail();
        $this->actingAs($kasir)->put("/customers/{$c->id}", ['name' => 'Budi S', 'phone' => '0812', 'address' => 'Jember'])
            ->assertRedirect('/customers');
        $this->assertDatabaseHas('customers', ['name' => 'Budi S']);

        $this->actingAs($kasir)->delete("/customers/{$c->id}")->assertRedirect();
        $this->assertDatabaseCount('customers', 0);
    }
}
