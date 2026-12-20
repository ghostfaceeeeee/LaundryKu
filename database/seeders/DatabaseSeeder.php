<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Package;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['name' => 'Admin', 'email' => 'admin@laundryku.test', 'password' => 'password', 'role' => 'admin']);
        User::create(['name' => 'Kasir', 'email' => 'kasir@laundryku.test', 'password' => 'password', 'role' => 'kasir']);

        foreach ([['Reguler', 7000, 3], ['Express', 12000, 1], ['Premium', 10000, 2]] as [$name, $price, $days]) {
            Package::create(['name' => $name, 'price_per_kg' => $price, 'estimated_days' => $days]);
        }

        Customer::create(['name' => 'Budi Santoso', 'phone' => '081234567890', 'address' => 'Jl. Jawa No. 10, Jember']);
        Customer::create(['name' => 'Siti Aminah', 'phone' => '082345678901', 'address' => 'Jl. Kalimantan No. 5, Jember']);
        Customer::create(['name' => 'Rudi Hartono', 'phone' => '083456789012', 'address' => 'Jl. Sumatra No. 22, Jember']);
    }
}
