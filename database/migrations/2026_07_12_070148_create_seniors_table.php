<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSeniorsTable extends Migration
{
    public function up(): void
    {
        Schema::create('seniors', function (Blueprint $table) {
            $table->id();

            // Basic identity
            $table->string('last_name');
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->date('birthdate');
            $table->integer('age')->nullable();

            // Physical info
            $table->decimal('weight', 5, 2)->nullable(); // kg
            $table->decimal('height', 5, 2)->nullable(); // in

            // Address
            $table->string('birthplace')->nullable();
            $table->enum('gender', ['Lalaki','Babae'])->nullable();
            $table->string('civil_status')->nullable();
            $table->string('spouse_name')->nullable();

            $table->foreignId('barangay_id')->constrained()->onDelete('cascade');
            $table->foreignId('sitio_zone_id')->constrained()->onDelete('cascade');

            // Socio-economic
            $table->string('annual_income');
            $table->string('education_level');
            $table->string('course')->nullable();
            $table->string('skills')->nullable();

            // Pension
            $table->enum('pension', ['Oo','Hindi'])->nullable();
            $table->enum('pension_source', ['Government','Private','Relatives'])->nullable();

            // Illnesses (store as JSON for flexibility)
            $table->json('illnesses')->nullable();
            $table->string('illness_other')->nullable();
            $table->enum('illness_other_status', ['Oo','Hindi'])->nullable();

            // Assistance (store as JSON arrays)
            $table->json('assistance_received')->nullable();
            $table->json('assistance_needed')->nullable();

            // Account info
            $table->string('username')->unique();
            $table->string('password');

            // Contact info
            $table->string('email')->unique();
            $table->string('phone');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seniors');
    }
}
