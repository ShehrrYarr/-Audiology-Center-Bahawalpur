<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->string('person', 60);      // a founder's slug, see App\Support\Team
            $table->string('title', 150);
            $table->string('path');
            $table->string('thumb_path');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['person', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
