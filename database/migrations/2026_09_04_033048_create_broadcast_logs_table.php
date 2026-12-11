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
    Schema::create('broadcast_logs', function (Blueprint $table) {
        $table->id();
        $table->foreignId('broadcast_id')->constrained()->cascadeOnDelete();
        $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
        $table->string('phone_number');
        $table->enum('status', ['sent', 'failed'])->default('sent');
        $table->text('error_message')->nullable();
        $table->timestamp('sent_at')->nullable();
        $table->timestamps();
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('broadcast_logs');
    }
};
