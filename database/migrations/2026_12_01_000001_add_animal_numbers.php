<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('animals', function (Blueprint $table): void {
            $table->unsignedSmallInteger('animal_year')->nullable()->after('id');
            $table->unsignedInteger('animal_sequence')->nullable()->after('animal_year');
            $table->string('animal_number', 32)->nullable()->after('animal_sequence');
            $table->index(['mosque_id', 'animal_year']);
            $table->unique(['mosque_id', 'animal_year', 'animal_sequence']);
            $table->unique(['mosque_id', 'animal_number']);
        });

        // Keep existing records addressable while the application starts assigning numbers.
        $year = (int) date('Y');
        foreach (DB::table('animals')->whereNull('animal_number')->orderBy('id')->get() as $animal) {
            $sequence = ((int) DB::table('animals')->where('mosque_id', $animal->mosque_id)->where('animal_year', $year)->max('animal_sequence')) + 1;
            DB::table('animals')->where('id', $animal->id)->update([
                'animal_year' => $year,
                'animal_sequence' => $sequence,
                'animal_number' => sprintf('QB-%d-%03d', $year, $sequence),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('animals', function (Blueprint $table): void {
            $table->dropUnique(['mosque_id', 'animal_number']);
            $table->dropUnique(['mosque_id', 'animal_year', 'animal_sequence']);
            $table->dropIndex(['mosque_id', 'animal_year']);
            $table->dropColumn(['animal_year', 'animal_sequence', 'animal_number']);
        });
    }
};
