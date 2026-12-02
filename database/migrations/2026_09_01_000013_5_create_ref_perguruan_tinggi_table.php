<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Membuat tabel referensi 'ref_perguruan_tinggi' untuk daftar perguruan tinggi
 * yang digunakan pada instrumen studi lanjut (F18B) dan CRUD Superadmin.
 */
return new class extends Migration
{
    /**
     * Jalankan migrasi tabel ref_perguruan_tinggi.
     */
    public function up(): void
    {
        Schema::create('ref_perguruan_tinggi', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_pt', 50)->nullable()->unique();
            $table->string('nama_pt', 255)->index();
            $table->string('singkatan', 50)->nullable();
            $table->string('status_pt', 50)->nullable();
            // Relasi wilayah agar pencarian kampus dapat difilter & otomatis memetakan F5A0-F5A2
            $table->string('kode_negara', 10)->nullable()->default('ID')->index();
            $table->string('kode_provinsi', 10)->nullable()->index();
            $table->string('kode_kabupaten', 10)->nullable()->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('kode_provinsi')->references('kode_provinsi')->on('propinsi')->nullOnDelete();
            $table->foreign('kode_kabupaten')->references('kode_kabupaten')->on('kabupaten')->nullOnDelete();
        });
    }

    /**
     * Batalkan migrasi tabel ref_perguruan_tinggi.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_perguruan_tinggi');
    }
};
