<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SystemSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaults = [
            [
                'setting_key' => 'site_name',
                'setting_value' => 'OSCA SeniorCare',
            ],
            [
                'setting_key' => 'maintenance_mode',
                'setting_value' => '0',
            ],
            [
                'setting_key' => 'maintenance_message',
                'setting_value' => 'Ang sistema ay pansamantalang hindi magagamit dahil sa maintenance. Bumalik po mamaya.',
            ],
        ];

        foreach ($defaults as $setting) {
            DB::table('system_settings')->updateOrInsert(
                ['setting_key' => $setting['setting_key']],
                [
                    'setting_value' => $setting['setting_value'],
                    'updated_at' => now(),
                    'created_at' => DB::table('system_settings')
                        ->where('setting_key', $setting['setting_key'])
                        ->value('created_at') ?? now(),
                ]
            );
        }
    }
}
