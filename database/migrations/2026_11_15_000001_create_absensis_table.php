<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('absensis', function (Blueprint $t) {
            $t->id();
            $t->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $t->enum('tipe', ['masuk', 'pulang']);
            $t->date('tanggal');
            $t->time('waktu');
            $t->string('foto');
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->text('keterangan')->nullable();
            $t->timestamps();
            $t->unique(['driver_id', 'tipe', 'tanggal']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('absensis');
    }
};
