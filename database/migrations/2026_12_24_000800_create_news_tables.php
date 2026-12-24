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
            $table->string('slug', 120)->unique();
            $table->json('title');          // {"en": "...", "ur": "..."}
            $table->json('body');           // {"en": <editor document>, "ur": <editor document>}
            $table->boolean('is_published')->default(false);
            $table->boolean('is_pinned')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['is_published', 'published_at']);
        });

        // Uploaded while writing, so a picture has no post until the post is saved.
        Schema::create('news_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_post_id')->nullable()->constrained()->nullOnDelete();
            $table->string('path');
            $table->unsignedInteger('size');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_images');
        Schema::dropIfExists('news_posts');
    }
};
