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
    Schema::create('contacts', function (Blueprint $table) {
        $table->id();
        $table->foreignId('group_id')->nullable()->constrained()->nullOnDelete(); // Relasi ke tabel groups
        $table->string('name'); // Nama Kontak (misal: Budi Santoso)
        $table->string('phone_number'); // Nomor WA (misal: 6281298765432)
        $table->boolean('is_valid_wa')->default(true); // Status nomor valid WA
        $table->text('notes')->nullable(); // Catatan tambahan
        $table->timestamps();
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
