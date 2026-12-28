<?php

namespace App\Http\Controllers;

use App\Services\SeniorBenefitsReceived;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** "Mga Natanggap Ko": the senior's own list of what they have received, with a year filter and print. */
class SeniorBenefitsController extends Controller
{
    public function index(Request $request)
    {
        $seniorId = (int) session('senior_id');
        if (!$seniorId) {
            return redirect()->route('senior.login.form');
        }
        $senior = DB::table('seniors')->where('id', $seniorId)->first();
        $all = SeniorBenefitsReceived::for($seniorId);
        $years = SeniorBenefitsReceived::years($all);
        $year = (int) $request->query('year');
        $year = in_array($year, $years, true) ? $year : null;
        $items = $year ? $all->filter(fn ($item) => (int) substr($item['date'], 0, 4) === $year)->values() : $all;

        return view('senior.benefits', [
            'senior' => $senior,
            'items' => $items,
            'years' => $years,
            'year' => $year,
            'summary' => SeniorBenefitsReceived::summary($all),
            'shown' => SeniorBenefitsReceived::summary($items),
        ]);
    }
}
