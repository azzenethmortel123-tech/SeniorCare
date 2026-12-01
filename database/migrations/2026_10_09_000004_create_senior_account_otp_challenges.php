<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('senior_account_otp_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('senior_id')->constrained('seniors')->cascadeOnDelete();
            $table->char('session_hash', 64);
            $table->char('request_fingerprint', 64);
            $table->string('otp_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
            $table->index(['session_hash', 'request_fingerprint', 'consumed_at'], 'senior_otp_session_fingerprint_idx');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('senior_account_otp_challenges');
    }
};
