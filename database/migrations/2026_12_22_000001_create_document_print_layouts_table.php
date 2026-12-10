<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The saved arrangement of the printable documents page (sizes, order, copies, notes) per application or senior. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('document_print_layouts')) {
            return;
        }
        Schema::create('document_print_layouts', function (Blueprint $table) {
            $table->id();
            $table->string('owner_type', 20); // application | senior
            $table->unsignedBigInteger('owner_id');
            $table->longText('layout');
            $table->string('saved_by_name', 150)->nullable();
            $table->timestamps();
            $table->unique(['owner_type', 'owner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_print_layouts');
    }
};
