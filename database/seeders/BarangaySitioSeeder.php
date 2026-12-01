<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Barangay;
use App\Models\SitioZone;

class BarangaySitioSeeder extends Seeder
{
    public function run(): void
    {
        // Barangays with their sitios/zones
        $barangays = [
            'Alcadesma' => [
                'Sitio Looban','Sitio Badjang','Sitio Bagong Pook I','Sitio Bagong Pook II',
                'Sitio Centro','Sitio Tamaraw','Sitio Kanto','Sitio Bagong Silang',
                'Sitio Somos','Sitio Sabungan','Sitio Silangan'
            ],
            'Bato' => [
                'Almamia','Piit','Centro/Silangan','Kanluran','Bungahan','Lote','Gulod'
            ],
            'Conrazon' => [
                'Centro 1','Centro 2','Cupang','Cugunan','Hybrid','Quiapo','Bagong Pook',
                'Nia','Labo','Lanun','Little Baguio','Yugo','Langkawan'
            ],
            'Malo' => [
                'Sapangdagat','Centro','Paypay Ama','Manacsi','Sawmill','Talsi','Magod'
            ],
            'Manihala' => [
                'Palabiga','Kapelya','1 Water Fall','2 Water Fall','Tagaw','Abakahan','Gigit','Lower Apnagan'
            ],
            'Pag-asa' => [
                'Zone1','Zone2','Zone3a bliss','Zone3b bliss','Zone4','Zone5 Centro',
                'Zone6a lower','Zone6b lower','Zone7a upper','Zone7b upper'
            ],
            'Poblacion' => [
                'Barriohall','Maguinhawa','Masagana','Marketzone','Municipal','Dalisay','Malaya'
            ],
            'Proper Bansud' => [
                'Sitio Wawa','Sitio Corehousing','Sitio Bibihan','Sitio Tondo',
                'Sitio Tambong','Sitio Magtanggol','Sitio Lumbayan','Sitio Centro'
            ],
            'Rosacara' => [
                'Sitio Pastuhan','Sitio Kapehan','Sitio Centro','Sitio Bagong Sikat',
                'Sitio Bagong Pook','Sitio Conde','Sitio Core housing','Sitio Anaw'
            ],
            'Salcedo' => [
                'Sitio Malamig','Sitio Santa Maria','Sitio Core housing','Sitio Sto. Niño',
                'Sitio Maligaya','Sitio Laway 1','Sitio Laway 2','Sitio Salamia',
                'Sitio Ilocandia','Sitio Kantong putol'
            ],
            'Sumagui' => [
                'Sitio Aplaya','Sitio Burol 1','Sitio Burol 2','Sitio Catmon',
                'Sitio Kalye 11','Sitio Cumba'
            ],
            'Proper Tiguisan' => [
                'Sitio Burol','Sitio Ibaba','Sitio Ilaya'
            ],
            'Villa Pag-asa' => [
                'Sitio Aclejo','Sitio Apnagan','Sitio Catmon Section',
                'Sitio Maligaya','Sitio Ibong'
            ],
        ];

        foreach ($barangays as $brgyName => $sitios) {
            // Prevent duplicate barangays
            $barangay = Barangay::firstOrCreate(['name' => $brgyName]);

            foreach ($sitios as $sitioName) {
                // Prevent duplicate sitios for the same barangay
                SitioZone::firstOrCreate([
                    'name' => $sitioName,
                    'barangay_id' => $barangay->id,
                ]);
            }
        }
    }
}
