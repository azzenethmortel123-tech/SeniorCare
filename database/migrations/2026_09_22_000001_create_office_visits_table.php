<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('office_visits', function (Blueprint $table) {
            $table->id();
            $table->enum('visitor_type', ['Officer', 'Senior', 'Visitor']);
            $table->string('full_name');
            $table->string('contact_number')->nullable();
            $table->string('barangay')->nullable();
            $table->string('organization')->nullable();
            $table->string('purpose')->nullable();
            $table->string('office_service')->nullable();
            $table->string('staff_name')->nullable();
            $table->dateTime('time_in');
            $table->dateTime('time_out')->nullable();
            $table->string('status')->default('Logged In');
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('office_visits');
    }
};
