<?php

namespace App\Http\Controllers;

use App\Models\SitioZone;

class SeniorRegisterController extends Controller
{
    public function getSitios(int $barangay_id)
    {
        $sitios = SitioZone::where('barangay_id', $barangay_id)->get();
        return response()->json($sitios);
    }
}
