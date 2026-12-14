
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_schedules', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('title');
            $table->string('category', 50);
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');

            $table->text('note')->nullable();
            $table->string('teacher')->nullable();

            $table->boolean('is_completed')->default(false);
            $table->boolean('reminder_enabled')->default(false);
            $table->dateTime('reminder_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'date']);
            $table->index(['user_id', 'is_completed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_schedules');
    }
};
