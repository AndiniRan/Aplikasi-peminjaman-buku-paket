<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_pengembalian', function (Blueprint $table) {
            $table->id('detail_pengembalian_id');

            $table->unsignedBigInteger('pengembalian_id');
            $table->unsignedBigInteger('detail_peminjaman_id');
            $table->unsignedInteger('jumlah');

            $table->timestamps();

            $table->foreign('pengembalian_id')
                ->references('pengembalian_id')
                ->on('pengembalian')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreign('detail_peminjaman_id')
                ->references('detail_peminjaman_id')
                ->on('detail_peminjaman')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->unique(
                ['pengembalian_id', 'detail_peminjaman_id'],
                'detail_pengembalian_item_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pengembalian');
    }
};