<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi_penerima', function (Blueprint $table) {
            $table->id('notifikasi_penerima_id');

            $table->foreignId('notifikasi_id')
                ->constrained('notifikasi', 'notifikasi_id')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->timestamp('read_at')->nullable();

            $table->timestamps();

            $table->unique([
                'notifikasi_id',
                'user_id',
            ]);

            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi_penerima');
    }
};
