<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id('notifikasi_id');

            $table->string('judul', 200);
            $table->text('pesan');

            $table->enum('kategori', [
                'pengumuman',
                'informasi',
                'pengingat',
                'peringatan',
            ])->default('informasi');

            $table->enum('sumber', [
                'admin',
                'sistem',
            ])->default('admin');

            $table->foreignId('pengirim_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('target_penerima', 30)
                ->nullable();

            $table->timestamps();

            $table->index(['kategori', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
