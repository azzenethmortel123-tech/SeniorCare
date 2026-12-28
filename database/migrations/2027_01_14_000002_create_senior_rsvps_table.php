<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Dadalo ako / Hindi makakadalo": a senior's answer for an event or a payout, so the office knows
 * how many to expect. for_date is the date answered for; a moved date asks again.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('senior_rsvps')) {
            return;
        }
        Schema::create('senior_rsvps', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('senior_id');
            $table->string('kind', 10); // event | payout (ref_id: events.id | allowances.id)
            $table->unsignedBigInteger('ref_id');
            $table->string('answer', 10); // going | not_going
            $table->date('for_date')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();
            $table->unique(['senior_id', 'kind', 'ref_id']);
            $table->index(['kind', 'ref_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('senior_rsvps');
    }
};
