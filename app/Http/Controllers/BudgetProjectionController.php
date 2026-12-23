<?php

namespace App\Http\Controllers;

use App\Services\BudgetProjection;
use Illuminate\Http\Request;

/** OSCA Head > Decision Support (DSS) > Budget Projection. */
class BudgetProjectionController extends Controller
{
    public function index(Request $request)
    {
        $years = BudgetProjection::years();
        $year = (int) $request->query('year', $years[1]);
        if (!in_array($year, $years, true)) {
            $year = $years[1];
        }

        return view('admin.head.budget_projection', [
            'years' => $years,
            'projection' => BudgetProjection::for($year),
        ]);
    }
}
