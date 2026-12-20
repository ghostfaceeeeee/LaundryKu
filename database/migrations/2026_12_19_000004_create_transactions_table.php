<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code', 30)->unique();

            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('package_id')->constrained()->restrictOnDelete();

            $table->decimal('weight', 5, 2);
            $table->decimal('price_per_kg', 12, 2);   // snapshot harga saat transaksi
            $table->decimal('total_price', 12, 2);

            $table->enum('service_type', ['ambil_sendiri', 'antar_jemput']);
            $table->enum('status', ['menunggu', 'diproses', 'selesai', 'diambil'])->default('menunggu');
            $table->enum('payment_method', ['tunai', 'transfer']);
            $table->enum('payment_status', ['belum_bayar', 'lunas'])->default('belum_bayar');

            $table->string('payment_proof')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('payment_status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
