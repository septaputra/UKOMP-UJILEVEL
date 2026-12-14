
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_learning_awards', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Snapshot target agar riwayat tetap utuh
            // meskipun target aslinya diubah atau dihapus.
            $table->uuid('goal_uuid')->nullable();
            $table->string('goal_name');
            $table->string('goal_type', 50);

            $table->dateTime('earned_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'earned_at']);
            $table->index(['user_id', 'goal_uuid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_learning_awards');
    }
};
