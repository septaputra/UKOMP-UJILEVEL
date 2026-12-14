<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->string('target_type', 30)->nullable()->after('display_order');
            $table->unsignedBigInteger('target_id')->nullable()->after('target_type');
            $table->text('target_url')->nullable()->after('target_id');
            $table->timestamps();
        });

        Schema::create('banner_click_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('banner_id')->constrained('banners')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('clicked_at');
            $table->index(['banner_id', 'clicked_at']);
            $table->index(['user_id', 'clicked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banner_click_activities');

        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn(['target_type', 'target_id', 'target_url', 'created_at', 'updated_at']);
        });
    }
};
