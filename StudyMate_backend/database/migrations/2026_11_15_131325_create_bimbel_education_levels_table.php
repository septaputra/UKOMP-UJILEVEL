
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bimbel_education_levels', function (Blueprint $table) {
            $table->id();

            $table->foreignId('bimbel_id')
                ->constrained('bimbels')
                ->cascadeOnDelete();

            $table->enum('education_level', [
                'SD',
                'SMP',
                'SMA',
                'SMK',
                'Universitas',
                'UTBK',
                'Persiapan Ujian Lainnya',
            ]);

            $table->unique(
                ['bimbel_id', 'education_level'],
                'bimbel_education_levels_bimbel_level_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bimbel_education_levels');
    }
};
