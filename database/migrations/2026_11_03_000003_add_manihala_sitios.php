<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Manihala had no sitios listed, so seniors there could not pick one at registration. */
return new class extends Migration
{
    private const SITIOS = ['Palabiga', 'Kapelya', '1 Water Fall', '2 Water Fall', 'Tagaw', 'Abakahan', 'Gigit', 'Lower Apnagan'];

    public function up(): void
    {
        if (!Schema::hasTable('barangays') || !Schema::hasTable('sitio_zones')) {
            return;
        }

        $barangayId = DB::table('barangays')->where('name', 'Manihala')->value('id');
        if (!$barangayId) {
            return;
        }

        $hasTimestamps = Schema::hasColumn('sitio_zones', 'created_at');
        foreach (self::SITIOS as $name) {
            $exists = DB::table('sitio_zones')->where('barangay_id', $barangayId)->where('name', $name)->exists();
            if (!$exists) {
                DB::table('sitio_zones')->insert(['barangay_id' => $barangayId, 'name' => $name]
                    + ($hasTimestamps ? ['created_at' => now(), 'updated_at' => now()] : []));
            }
        }
    }

    public function down(): void
    {
        $barangayId = Schema::hasTable('barangays') ? DB::table('barangays')->where('name', 'Manihala')->value('id') : null;
        if ($barangayId && Schema::hasTable('sitio_zones')) {
            DB::table('sitio_zones')->where('barangay_id', $barangayId)->whereIn('name', self::SITIOS)->delete();
        }
    }
};
