<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\Package;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $kasir;
    private Customer $customer;
    private Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->kasir = User::factory()->create(['role' => 'kasir']);
        $this->customer = Customer::create(['name' => 'Budi', 'phone' => '0812', 'address' => 'Jl. Jawa, Jember']);
        $this->package = Package::create(['name' => 'Reguler', 'price_per_kg' => 7000, 'estimated_days' => 3]);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'customer_id' => $this->customer->id,
            'package_id' => $this->package->id,
            'weight' => 4,
            'service_type' => 'ambil_sendiri',
            'payment_method' => 'tunai',
        ], $override);
    }

    private function store(array $override = [])
    {
        return $this->actingAs($this->kasir)->post('/transactions', $this->payload($override));
    }

    public function test_transaction_is_saved_with_server_side_total(): void
    {
        $this->store()->assertRedirect();

        $t = Transaction::firstOrFail();
        $this->assertEquals(28000, (float) $t->total_price);
        $this->assertEquals('menunggu', $t->status);
        $this->assertEquals('belum_bayar', $t->payment_status);
        $this->assertEquals($this->kasir->id, $t->user_id);
        $this->assertMatchesRegularExpression('/^TRX-\d{8}-[A-Z0-9]{5}$/', $t->transaction_code);
    }

    public function test_old_transaction_keeps_price_after_package_price_changes(): void
    {
        $this->store();
        $this->package->update(['price_per_kg' => 9000]);

        $t = Transaction::firstOrFail();
        $this->assertEquals(7000, (float) $t->price_per_kg);
        $this->assertEquals(28000, (float) $t->total_price);
    }

    public function test_weight_below_one_kg_is_rejected(): void
    {
        $this->store(['weight' => 0.5])->assertSessionHasErrors('weight');
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_empty_input_is_rejected(): void
    {
        $this->actingAs($this->kasir)->post('/transactions', [])
            ->assertSessionHasErrors(['customer_id', 'package_id', 'weight', 'service_type', 'payment_method']);
    }

    public function test_inactive_package_is_rejected(): void
    {
        $this->package->update(['is_active' => false]);

        $this->store()->assertSessionHasErrors('package_id');
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_antar_jemput_creates_delivery_order(): void
    {
        $this->store([
            'service_type' => 'antar_jemput',
            'pickup_address' => 'Jl. Jawa',
            'delivery_address' => 'Jl. Kalimantan',
        ])->assertRedirect();

        $this->assertDatabaseCount('delivery_orders', 1);
        $this->assertEquals('Jl. Jawa', Transaction::first()->deliveryOrder->pickup_address);
    }

    public function test_antar_jemput_requires_addresses(): void
    {
        $this->store(['service_type' => 'antar_jemput'])
            ->assertSessionHasErrors(['pickup_address', 'delivery_address']);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_ambil_sendiri_creates_no_delivery_order(): void
    {
        $this->store();

        $this->assertDatabaseCount('transactions', 1);
        $this->assertEquals(0, DeliveryOrder::count());
    }

    public function test_invalid_proof_file_is_rejected_and_valid_one_is_stored_privately(): void
    {
        $this->store(['payment_method' => 'transfer', 'payment_proof' => UploadedFile::fake()->create('virus.exe', 10)])
            ->assertSessionHasErrors('payment_proof');
        $this->assertDatabaseCount('transactions', 0);

        $this->store(['payment_method' => 'transfer', 'payment_proof' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf')])
            ->assertSessionHasNoErrors();

        $t = Transaction::firstOrFail();
        Storage::disk('local')->assertExists($t->payment_proof);
        $this->actingAs($this->kasir)->get("/transactions/{$t->id}/proof")->assertOk();
    }

    public function test_proof_requires_login(): void
    {
        $this->store(['payment_method' => 'transfer', 'payment_proof' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf')]);
        $t = Transaction::firstOrFail();

        $this->app["auth"]->forgetGuards();
        $this->get("/transactions/{$t->id}/proof")->assertRedirect('/login');
    }

    public function test_status_flows_in_order_and_pickup_requires_payment(): void
    {
        $this->store();
        $t = Transaction::firstOrFail();

        $this->actingAs($this->kasir)->patch("/transactions/{$t->id}/status");
        $this->actingAs($this->kasir)->patch("/transactions/{$t->id}/status");
        $this->assertEquals('selesai', $t->fresh()->status);

        // belum lunas -> tidak boleh diambil
        $this->actingAs($this->kasir)->patch("/transactions/{$t->id}/status")->assertSessionHas('error');
        $this->assertEquals('selesai', $t->fresh()->status);

        $this->actingAs($this->kasir)->patch("/transactions/{$t->id}/payment");
        $this->assertEquals('lunas', $t->fresh()->payment_status);

        $this->actingAs($this->kasir)->patch("/transactions/{$t->id}/status");
        $this->assertEquals('diambil', $t->fresh()->status);
    }

    public function test_transfer_cannot_be_marked_paid_without_proof(): void
    {
        $this->store(['payment_method' => 'transfer']);
        $t = Transaction::firstOrFail();

        $this->actingAs($this->kasir)->patch("/transactions/{$t->id}/payment")->assertSessionHas('error');
        $this->assertEquals('belum_bayar', $t->fresh()->payment_status);

        $this->actingAs($this->kasir)->patch("/transactions/{$t->id}/payment", [
            'payment_proof' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ]);
        $this->assertEquals('lunas', $t->fresh()->payment_status);
    }

    public function test_delivery_must_be_picked_up_before_delivered(): void
    {
        $this->store(['service_type' => 'antar_jemput', 'pickup_address' => 'A', 'delivery_address' => 'B']);
        $t = Transaction::firstOrFail();

        $this->actingAs($this->kasir)->patch("/transactions/{$t->id}/delivery", ['field' => 'delivery_status'])
            ->assertSessionHas('error');

        $this->actingAs($this->kasir)->patch("/transactions/{$t->id}/delivery", ['field' => 'pickup_status']);
        $this->actingAs($this->kasir)->patch("/transactions/{$t->id}/delivery", ['field' => 'delivery_status']);

        $this->assertEquals('diantar', $t->deliveryOrder->fresh()->delivery_status);
    }

    public function test_search_and_filter_affect_results(): void
    {
        $siti = Customer::create(['name' => 'Siti', 'phone' => '0813', 'address' => 'y']);
        $this->store();
        $this->store(['customer_id' => $siti->id]);
        Transaction::where('customer_id', $siti->id)->update(['status' => 'selesai']);

        $this->actingAs($this->kasir)->get('/transactions?q=Budi')
            ->assertSee('Budi')->assertDontSee('Siti');

        $this->actingAs($this->kasir)->get('/transactions?status=selesai')
            ->assertSee('Siti')->assertDontSee('Budi');
    }

    public function test_list_is_paginated_by_ten(): void
    {
        foreach (range(1, 12) as $i) {
            $this->store();
        }

        $this->actingAs($this->kasir)->get('/transactions')
            ->assertViewHas('transactions', fn ($p) => $p->count() === 10 && $p->total() === 12);
        $this->actingAs($this->kasir)->get('/transactions?page=2')
            ->assertViewHas('transactions', fn ($p) => $p->count() === 2);
    }
}
