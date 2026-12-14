
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();

            $table->string('title', 255);
            $table->string('youtube_url', 255);
            $table->string('youtube_video_id', 50)->unique();

            $table->enum('education_level', [
                'SD',
                'SMP',
                'SMA',
                'SMK',
                'Universitas',
                'UTBK',
                'Persiapan Ujian Lainnya',
            ]);

            $table->string('thumbnail_url', 255)->nullable();
            $table->string('custom_thumbnail_path', 255)->nullable();

            $table->enum('status', [
                'draft',
                'published',
                'archived',
            ])->default('draft');

            $table->enum('availability_status', [
                'pending',
                'available',
                'unavailable',
            ])->default('pending');

            $table->unsignedInteger('display_order')->nullable();

            $table->dateTime('last_checked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
