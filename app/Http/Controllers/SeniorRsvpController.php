<?php

namespace App\Http\Controllers;

use App\Services\SeniorRsvp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** The senior answers "Dadalo ako" / "Hindi makakadalo" for an event or a payout. */
class SeniorRsvpController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $seniorId = (int) session('senior_id');
        abort_unless($seniorId && SeniorRsvp::ready(), 404);
        $data = $request->validate([
            'kind' => ['required', Rule::in([SeniorRsvp::EVENT, SeniorRsvp::PAYOUT])],
            'ref_id' => ['required', 'integer', 'min:1'],
            'answer' => ['required', Rule::in(SeniorRsvp::ANSWERS)],
        ]);
        $senior = DB::table('seniors')->where('id', $seniorId)->first();
        abort_unless($senior, 404);
        // Only the senior's own payouts and events they can see, and not after the day.
        $date = SeniorRsvp::answerableDate($senior, $data['kind'], (int) $data['ref_id']);
        abort_unless($date, 404);

        SeniorRsvp::answer($seniorId, $data['kind'], (int) $data['ref_id'], $data['answer'], $date);
        $message = $data['answer'] === SeniorRsvp::GOING
            ? __('Thank you. We will remind you a day before.')
            : ($data['kind'] === SeniorRsvp::PAYOUT ? __('Noted. You can send a representative with your authorization letter.') : __('Noted. Thank you for letting us know.'));

        return redirect()->to(url()->previous() . '#' . $data['kind'] . '-' . $data['ref_id'])->with('success', $message);
    }
}
