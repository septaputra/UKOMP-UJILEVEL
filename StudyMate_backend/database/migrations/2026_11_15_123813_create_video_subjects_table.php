
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_subjects', function (Blueprint $table) {
            $table->id();

            $table->foreignId('video_id')
                ->constrained('videos')
                ->cascadeOnDelete();

            $table->string('subject', 100);
            $table->string('subject_normalized', 100);

            $table->unique(
                ['video_id', 'subject_normalized'],
                'video_subjects_video_subject_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_subjects');
    }
};
