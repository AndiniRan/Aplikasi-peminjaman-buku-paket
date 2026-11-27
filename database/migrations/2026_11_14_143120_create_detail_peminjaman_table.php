<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_peminjaman', function (Blueprint $table) {
            $table->id('detail_peminjaman_id');

            $table->unsignedBigInteger('peminjaman_id');
            $table->unsignedBigInteger('buku_id');
            $table->unsignedInteger('jumlah');

            $table->timestamps();

            $table->foreign('peminjaman_id')
                ->references('peminjaman_id')
                ->on('peminjaman')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreign('buku_id')
                ->references('id')
                ->on('buku')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            // Buku yang sama hanya satu baris per peminjaman
            $table->unique(
                ['peminjaman_id', 'buku_id'],
                'detail_peminjaman_buku_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_peminjaman');
    }
};