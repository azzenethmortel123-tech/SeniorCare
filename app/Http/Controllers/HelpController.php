<?php

namespace App\Http\Controllers;

use App\Services\SupportDesk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * "Need help?" on the landing page, the login pages and inside the senior portal:
 * file a concern (it becomes a ticket with a random number) and track it with that number.
 */
class HelpController extends Controller
{
    public function store(Request $request)
    {
        abort_unless(SupportDesk::ready(), 503, 'The help desk is not set up yet.');
        $seniorId = (int) session('senior_id') ?: null;

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'osca_id_no' => [$seniorId ? 'nullable' : 'required', 'string', 'max:80'],
            'phone' => [$seniorId ? 'nullable' : 'required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'category' => ['required', Rule::in(array_keys(SupportDesk::CATEGORIES))],
            'message' => 'required|string|min:10|max:2000',
            'application_id' => 'nullable|integer',
            'source' => 'nullable|in:landing,login,portal,archived',
        ], [
            'osca_id_no.required' => 'Ilagay ang iyong OSCA ID.',
            'phone.required' => 'Ilagay ang numero ng iyong telepono.',
            'phone.regex' => 'Hindi tama ang numero ng telepono.',
            'message.min' => 'Isulat nang mas buo ang iyong concern (hindi bababa sa 10 letra).',
        ]);

        // A senior can only point to their own application.
        if (!empty($data['application_id'])) {
            $owned = $seniorId && DB::table('service_applications')->where('id', $data['application_id'])->where('senior_id', $seniorId)->exists();
            $data['application_id'] = $owned ? (int) $data['application_id'] : null;
        }

        $ticket = SupportDesk::create($data, $seniorId, $seniorId ? 'portal' : ($data['source'] ?? 'landing'));
        $message = 'Natanggap ang iyong concern. Ang ticket number mo ay ' . $ticket->ticket_no . '. Itago ito para ma-track ang update.'
            . ($ticket->email ? ' Ipapadala rin ang mga update sa iyong email.' : '');

        if ($request->expectsJson()) {
            return response()->json(['ticket_no' => $ticket->ticket_no, 'message' => $message]);
        }

        return redirect()->route('help.track', ['ticket' => $ticket->ticket_no])->with('status', $message);
    }

    public function track(Request $request)
    {
        $ticketNo = (string) $request->query('ticket', '');
        $result = $ticketNo !== '' && SupportDesk::ready() ? SupportDesk::track($ticketNo) : null;

        return view('help.track', [
            'ticketNo' => SupportDesk::normalizeTicketNo($ticketNo),
            'searched' => $ticketNo !== '',
            'result' => $result,
        ]);
    }
}
