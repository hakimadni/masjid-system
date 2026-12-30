<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite' || ! Schema::hasTable('wakaf_records')) {
            return;
        }

        $foreignKeys = DB::select('PRAGMA foreign_key_list(wakaf_records)');
        $hasBrokenFk = collect($foreignKeys)->contains(fn ($fk) => ($fk->table ?? null) === 'wakaf_wakifs');

        if (! $hasBrokenFk) {
            return;
        }

        Schema::disableForeignKeyConstraints();
        try {
            Schema::table('wakaf_records', function (Blueprint $table) {
                $table->dropForeign(['wakaf_wakif_id']);
                $table->foreign('wakaf_wakif_id')
                    ->references('id')
                    ->on('wakaf_wakif')
                    ->nullOnDelete();
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    public function down(): void
    {
        // Forward-only integrity fix.
    }
};
