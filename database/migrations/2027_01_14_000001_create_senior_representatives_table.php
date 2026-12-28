<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * People a senior trusts to claim for them (kinatawan). Saved once on the profile, then picked
 * at payouts and printed on the authorization letter instead of being typed in every time.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('senior_representatives')) {
            return;
        }
        Schema::create('senior_representatives', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('senior_id')->index();
            $table->string('full_name', 150);
            $table->string('relation', 80);
            $table->string('phone', 20)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('added_by_type', 20)->default('senior'); // senior | staff
            $table->string('added_by_name', 150)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('senior_representatives');
    }
};
