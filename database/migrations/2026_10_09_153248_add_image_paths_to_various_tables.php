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
        Schema::table('assets', function (Blueprint $table) {
            $table->string('photo_path')->nullable();
        });

        Schema::table('animals', function (Blueprint $table) {
            $table->string('photo_path')->nullable();
        });

        Schema::table('wakaf_records', function (Blueprint $table) {
            $table->string('proof_path')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('photo_path');
        });

        Schema::table('animals', function (Blueprint $table) {
            $table->dropColumn('photo_path');
        });

        Schema::table('wakaf_records', function (Blueprint $table) {
            $table->dropColumn('proof_path');
        });
    }
};
