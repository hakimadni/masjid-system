<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('collaboration_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pool_id')->constrained('collaboration_pools')->cascadeOnDelete();
            $table->foreignId('requesting_mosque_id')->constrained('mosques')->cascadeOnDelete();
            $table->decimal('amount_requested', 10, 2);
            $table->enum('status', ['pending', 'approved', 'fulfilled'])->default('pending');
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('collaboration_claims');
    }
};