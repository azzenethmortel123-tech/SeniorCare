<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Some registration channels used to save gender as raw Filipino text
 * ("Lalaki" / "Babae") while others saved English ("Male" / "Female").
 * This normalizes every existing record to the English canonical value
 * so the whole app (filters, badges, reports, PDFs) reads one format.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('seniors')->where('gender', 'Lalaki')->update(['gender' => 'Male']);
        DB::table('seniors')->where('gender', 'Babae')->update(['gender' => 'Female']);
    }

    public function down(): void
    {
        // Intentionally left blank — original raw values aren't worth restoring.
    }
};
