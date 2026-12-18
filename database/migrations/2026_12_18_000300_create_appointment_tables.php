<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 16)->unique();
            $table->string('patient_name');
            $table->string('phone', 32);
            $table->unsignedSmallInteger('age');
            $table->string('age_unit', 8)->default('years');
            $table->string('gender', 8);
            $table->string('referring_doctor')->nullable();
            $table->date('preferred_date');
            $table->text('notes')->nullable();
            $table->string('prescription_path')->nullable();
            $table->string('status', 16)->default('pending');
            $table->string('locale', 5)->default('en');
            $table->text('admin_note')->nullable();
            $table->timestamps();

            $table->index(['preferred_date', 'status']);
            $table->index('phone');
        });

        Schema::create('appointment_service', function (Blueprint $table) {
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->primary(['appointment_id', 'service_id']);
        });

        Schema::create('date_overrides', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->boolean('is_closed')->default(true);
            $table->unsignedSmallInteger('max_bookings')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('date_overrides');
        Schema::dropIfExists('appointment_service');
        Schema::dropIfExists('appointments');
    }
};
