<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengembalian', function (Blueprint $table) {
            $table->id('pengembalian_id');

            $table->unsignedBigInteger('peminjaman_id');

            $table->dateTime('tanggal_pengembalian');

            $table->timestamps();

            $table->foreign('peminjaman_id')
                ->references('peminjaman_id')
                ->on('peminjaman')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengembalian');
    }
};
