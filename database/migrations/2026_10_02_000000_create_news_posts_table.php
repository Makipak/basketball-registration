<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_posts', function (Blueprint $table) {
            $table->id();
            $table->string('permalink');                 // link postingan Instagram
            $table->string('image_path');                // relatif ke disk "public", mis. news/abc.webp
            $table->enum('media_type', ['IMAGE', 'VIDEO', 'CAROUSEL_ALBUM'])->default('IMAGE');
            $table->text('caption')->nullable();
            $table->timestamp('posted_at');
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'posted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_posts');
    }
};
