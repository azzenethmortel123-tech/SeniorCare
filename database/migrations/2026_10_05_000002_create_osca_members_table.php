<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('osca_members', function (Blueprint $table) {
            $table->id();
            $table->string('group_key', 40);
            $table->string('position', 150);
            $table->string('member_name', 150);
            $table->unsignedBigInteger('barangay_id')->nullable()->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['group_key', 'sort_order']);
        });

        $officeMembers = [
            ['executive', 'Municipal Mayor', 'Ronaldo M. Morada', 1],
            ['office_leader', 'MSWDO', 'Violeta A. Nazareno', 1],
            ['office_leader', 'OSCA Head', 'Gavina C. Cay', 2],
            ['office_leader', 'Focal Person for Senior Citizen', 'Camille R. Sadicon', 3],
            ['office_leader', 'Federation President', 'Maura C. Javier', 4],
            ['office_leader', 'Asst. Secretary', 'Jean E. Mansalapuz', 5],
            ['office_staff', 'Job Order', 'Liza Fe F. Timbal', 1],
            ['office_staff', 'Job Order', 'Mery Jane R. Balderama', 2],
            ['office_staff', 'Job Order', 'Mary Grace M. Patino', 3],
            ['office_staff', 'Job Order', 'Evelyn C. Bico', 4],
            ['office_staff', 'Job Order', 'Marlin R. Marasigan', 5],
        ];

        foreach ($officeMembers as [$group, $position, $name, $sortOrder]) {
            DB::table('osca_members')->insert([
                'group_key' => $group,
                'position' => $position,
                'member_name' => $name,
                'sort_order' => $sortOrder,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $barangayRepresentatives = [
            'alcadesma' => 'Dolores M. Macalindong',
            'bato' => 'Bernabe M. Orepol',
            'conrazon' => 'Evelyn L. Aquino',
            'malo' => 'Felicidad D. Enrico',
            'manihala' => 'Rosalina M. Valencia',
            'pagasa' => 'Fe G. Sitjar',
            'poblacion' => 'Maura C. Javier',
            'properbansud' => 'Dulzura M. Rio',
            'propertiguisan' => 'Josefina V. Casapao',
            'rosacara' => 'Noly F. Pedillo',
            'salcedo' => 'Marcia D. Catipon',
            'sumagui' => 'Elena C. Reyes',
            'villapagasa' => 'Evelyn R. Ramirez',
        ];

        if (Schema::hasTable('barangays')) {
            foreach (DB::table('barangays')->orderBy('id')->get(['id', 'name']) as $index => $barangay) {
                $normalizedName = strtolower((string) preg_replace('/[^a-z]/i', '', $barangay->name));

                DB::table('osca_members')->insert([
                    'group_key' => 'barangay',
                    'position' => 'Barangay President',
                    'member_name' => $barangayRepresentatives[$normalizedName] ?? '',
                    'barangay_id' => $barangay->id,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('osca_members');
    }
};
