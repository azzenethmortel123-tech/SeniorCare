<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One-time codes (OTP) sent by email or SMS: admin sign-in, forgot password, a new phone or email on the
 * profile, and the contact details given on registration. Only a hash of each code is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('otp_codes')) {
            return;
        }
        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('purpose', 40);            // admin_login, password_reset, contact_change, registration
            $table->string('subject', 120);           // who or what the code is for, e.g. "admins:5", "senior:12"
            $table->string('channel', 10);            // email or sms
            $table->string('destination', 255);       // the address or number it was sent to
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['purpose', 'subject', 'channel']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_codes');
    }
};
