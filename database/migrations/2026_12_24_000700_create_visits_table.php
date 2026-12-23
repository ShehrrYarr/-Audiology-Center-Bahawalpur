<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per visitor per day. visitor_id is a random cookie value, not personal data.
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->uuid('visitor_id');
            $table->date('visited_on')->index();
            $table->unsignedInteger('views')->default(1);
            $table->timestamps();
            $table->unique(['visitor_id', 'visited_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
