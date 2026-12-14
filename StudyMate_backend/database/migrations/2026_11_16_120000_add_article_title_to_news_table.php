<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news', function (Blueprint $table) {
            $table->string('article_title', 255)->nullable()->after('title');
            $table->text('summary')->nullable()->change();
            $table->string('category', 100)->nullable()->change();
            $table->string('source_name', 255)->nullable()->change();
        });

        DB::table('news')
            ->whereNull('article_title')
            ->update(['article_title' => DB::raw('title')]);
    }

    public function down(): void
    {
        Schema::table('news', function (Blueprint $table) {
            $table->text('summary')->nullable(false)->change();
            $table->string('category', 100)->nullable(false)->change();
            $table->string('source_name', 255)->nullable(false)->change();
            $table->dropColumn('article_title');
        });
    }
};
