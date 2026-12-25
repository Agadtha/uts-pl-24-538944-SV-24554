<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->enum('tipe', ['masuk', 'keluar']);
            $table->unsignedInteger('jumlah');
            $table->unsignedInteger('stok_sesudah');
            $table->date('tanggal');
            $table->unsignedInteger('urutan');
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->unique(['tipe', 'tanggal', 'urutan']);
            $table->index(['barang_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok');
    }
};