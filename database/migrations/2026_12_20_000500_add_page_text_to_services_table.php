<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Longer text for each service's own page: {"en": "...", "ur": "..."}. */
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->json('details')->nullable()->after('summary');
            $table->json('audience')->nullable()->after('details');
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['details', 'audience']);
        });
    }
};
