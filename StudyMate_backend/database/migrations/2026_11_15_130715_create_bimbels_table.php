
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bimbels', function (Blueprint $table) {
            $table->id();

            $table->string('name', 255);
            $table->string('name_normalized', 255);
            $table->string('phone', 30);
            $table->string('phone_normalized', 30);

            $table->enum('category', [
                'offline',
                'online',
                'hybrid',
            ]);

            $table->text('description');
            $table->string('logo_path', 255)->nullable();

            $table->string('province', 100);
            $table->string('city', 100);
            $table->text('address');

            $table->string('email', 255)->nullable();
            $table->string('website_url', 255)->nullable();
            $table->text('google_maps_url')->nullable();

            $table->unsignedBigInteger('minimum_price')->nullable();
            $table->unsignedBigInteger('maximum_price')->nullable();

            $table->enum('status', [
                'draft',
                'published',
            ])->default('draft');

            $table->unsignedInteger('display_order')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['name_normalized', 'phone_normalized'],
                'bimbels_name_phone_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bimbels');
    }
};
