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
    Schema::create('broadcasts', function (Blueprint $table) {
        $table->id();
        $table->foreignId('device_id')->constrained()->cascadeOnDelete(); // WA pengirim
        $table->foreignId('group_id')->nullable()->constrained()->nullOnDelete(); // Grup tujuan
        $table->string('name'); // Nama Campaign
        $table->text('message'); // Isi pesan (support {nama})
        $table->string('attachment_path')->nullable(); // Path file gambar/dokumen
        $table->integer('delay_seconds')->default(5); // Delay antar pesan (anti-ban)
        $table->enum('status', ['draft', 'pending', 'sending', 'completed', 'failed'])->default('pending');
        $table->integer('total_recipients')->default(0);
        $table->integer('sent_count')->default(0);
        $table->integer('failed_count')->default(0);
        $table->timestamp('scheduled_at')->nullable();
        $table->timestamps();
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('broadcasts');
    }
};
