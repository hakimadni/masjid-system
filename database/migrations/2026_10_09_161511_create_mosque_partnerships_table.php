<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('mosque_partnerships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_mosque_id')->constrained('mosques')->cascadeOnDelete();
            $table->foreignId('receiver_mosque_id')->constrained('mosques')->cascadeOnDelete();
            $table->enum('status', ['pending', 'accepted', 'rejected'])->default('pending');
            $table->timestamps();
            $table->unique(['sender_mosque_id', 'receiver_mosque_id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('mosque_partnerships');
    }
};