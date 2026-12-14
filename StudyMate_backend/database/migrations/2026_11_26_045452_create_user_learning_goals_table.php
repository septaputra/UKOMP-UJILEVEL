
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_learning_goals', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('name');
            $table->string('type', 50);
            $table->unsignedInteger('target_value');
            $table->dateTime('deadline_at')->nullable();
            $table->text('description')->nullable();
            $table->dateTime('completed_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'type']);
            $table->index(['user_id', 'completed_at']);
            $table->index(['user_id', 'deadline_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_learning_goals');
    }
};