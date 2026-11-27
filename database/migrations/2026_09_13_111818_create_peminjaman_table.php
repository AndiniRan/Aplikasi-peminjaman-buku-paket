<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id('peminjaman_id');

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            // NULL untuk peminjaman manual Admin
            $table->unsignedBigInteger('pengajuan_id')
                ->nullable();

            $table->dateTime('tanggal_pinjam');
            $table->dateTime('tanggal_jatuh_tempo');

            $table->enum('status', [
                'dipinjam',
                'dikembalikan',
                'terlambat',
            ])->default('dipinjam');

            $table->timestamps();

            $table->foreign('pengajuan_id')
                ->references('pengajuan_id')
                ->on('pengajuan_peminjaman')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->unique('pengajuan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman');
    }
};
