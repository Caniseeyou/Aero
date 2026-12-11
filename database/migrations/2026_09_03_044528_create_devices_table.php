<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('devices', function (Blueprint $table) {
        $table->id();
        $table->string('name'); // Contoh: CS Utama Kantor
        $table->string('phone_number')->nullable(); // Nomor WA yang terhubung
        $table->string('session_id')->unique(); // ID sesi unik (misal: session_cs_01)
        $table->enum('status', ['connected', 'disconnected', 'scan_required'])->default('scan_required');
        $table->text('qr_code')->nullable(); // Simpan string/data QR code
        $table->timestamp('last_active_at')->nullable(); // Waktu terakhir aktif
        $table->timestamps();
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
