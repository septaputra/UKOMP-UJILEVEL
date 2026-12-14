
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
        Schema::create('news', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->text('summary');
            $table->string('category', 100);
            $table->string('thumbnail_url', 255);
            $table->string('source_name', 255);
            $table->text('source_url');
            $table->char('source_url_hash', 64)->unique();
            $table->enum('status', ['draft', 'published']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news');
    }
};