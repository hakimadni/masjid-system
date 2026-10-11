<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('collaboration_pools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mosque_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['qurban_meat', 'zakat_fitrah', 'zakat_maal']);
            $table->string('title');
            $table->decimal('surplus_amount', 10, 2);
            $table->decimal('distributed_amount', 10, 2)->default(0);
            $table->string('unit');
            $table->enum('status', ['available', 'allocated', 'closed'])->default('available');
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('collaboration_pools');
    }
};