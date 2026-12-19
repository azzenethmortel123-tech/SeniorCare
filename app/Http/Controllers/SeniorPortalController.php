<?php

namespace App\Http\Controllers;

use App\Services\SeniorIncentives;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\SeniorHealthUpdate;
use App\Models\Conversation;
use App\Models\ChatMessage;
use App\Models\Notification;
use App\Models\SeniorIllness;
use App\Services\AuditLogService;
use App\Services\SeniorHealthUpdateService;
use App\Mail\ServiceApplicationUpdateMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
class SeniorPortalController extends Controller
{
    protected function seniorAnnouncementsQuery()
    {
        $seniorId = session('senior_id');
        $senior = $seniorId ? DB::table('seniors')->where('id', $seniorId)->first() : null;
        $barangayName = null;

        if ($senior && !empty($senior->barangay_id)) {
            $barangay = DB::table('barangays')->where('id', $senior->barangay_id)->first();
            $barangayName = $barangay->name ?? null;
        }

        $brgyTarget = $barangayName ? 'Mga Senior ng Brgy. ' . $barangayName : null;
        $barangayId = $senior->barangay_id ?? null;

        $query = DB::table('announcements')
            ->where('archived', 0)
            ->where('approval_status', 'approved')
            ->where(function ($q) use ($brgyTarget) {
                $q->where('audience', 'Seniors')
                  ->orWhere('audience', 'Panglahatan')
                  ->orWhere('audience', 'Lahat ng Senior Citizens')
                  ->orWhere('audience', 'All')
                  ->orWhere(function ($sub) use ($brgyTarget) {
                      if ($brgyTarget) {
                          $sub->where('audience', $brgyTarget);
                      }
                  })
                  ->orWhereNull('audience')
                  ->orWhere('audience', '');
            })
            ->where(function ($q) use ($barangayId) {
                $q->whereNull('barangay_ids')
                    ->orWhereJsonLength('barangay_ids', 0);

                if ($barangayId) {
                    $q->orWhereJsonContains('barangay_ids', (int) $barangayId);
                }
            });

        return $query;
    }

    protected function seniorServiceCatalog($senior)
    {
        $catalog = [];

        foreach (\App\Services\ServiceCatalog::all() as $slug => $service) {
            $entry = [
                'title' => $service['title'] ?? $slug,
                'description' => $service['description'] ?? '',
                'office' => $service['office'] ?? 'OSCA Office',
                'location' => $service['location'] ?? null,
                'processing_hours' => $service['processing_hours'] ?? null,
                'requirements' => $service['requirements'] ?? [],
                'age_rule' => $service['age_rule'] ?? 'all',
                'age_from' => $service['age_from'] ?? null,
                'age_to' => $service['age_to'] ?? null,
                'specific_ages' => $service['specific_ages'] ?? null,
                'age_groups' => $service['age_groups'] ?? [],
                'claim_frequency' => $service['claim_frequency'] ?? 'unlimited',
                'age_label' => $service['age_label'] ?? null,
                'classification_id' => $service['classification_id'] ?? null,
                'subclass_id' => $service['subclass_id'] ?? null,
                'requirement_rows' => $service['requirement_rows'] ?? [],
                'target_audience' => $service['target_audience'] ?? 'Seniors',
                'category' => $service['category'] ?? null,
                'service_id' => $service['id'] ?? null,
                'form_name' => $service['form_name'] ?? null,
                'eligible' => true,
                'ineligible_reason' => null,
            ];

            $entry['eligible'] = $this->serviceMatchesSeniorCriteria($senior, $entry);
            if (!$entry['eligible']) {
                $entry['ineligible_reason'] = 'Para lang ito sa edad: ' . ($entry['age_label'] ?? '') . '.';
            }
            // How often it can be availed, and how many times this senior already did.
            $entry['availed'] = $senior ? \App\Services\ServiceCatalog::availability($slug, $entry['claim_frequency'], (int) $senior->id) : null;
            if ($entry['eligible'] && $entry['availed'] && !$entry['availed']['allowed']) {
                $entry['eligible'] = false;
                $entry['ineligible_reason'] = $entry['availed']['reason'];
            }

            $catalog[$slug] = $entry;
        }

        return SeniorIncentives::catalogFor($senior) + $catalog;
    }

    /** Age rule the OSCA Head set for the service: all ages, specific ages, or an age group. */
    protected function serviceMatchesSeniorCriteria($senior, array $service): bool
    {
        $age = SeniorIncentives::ageOf($senior);

        return match ($service['age_rule'] ?? 'all') {
            'specific' => in_array($age, array_map('intval', preg_split('/[\s,;]+/', (string) ($service['specific_ages'] ?? ''), -1, PREG_SPLIT_NO_EMPTY)), true),
            'range' => !empty($service['age_groups'])
                ? collect($service['age_groups'])->contains(fn ($group) => $age >= $group[0] && $age <= $group[1])
                : (empty($service['age_from']) || $age >= (int) $service['age_from']) && (empty($service['age_to']) || $age <= (int) $service['age_to']),
            default => true,
        };
    }

    protected function normalizeIllnessName(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        return trim(preg_replace('/\s+/', ' ', (string) $value));
    }

    public function assistantQuickReply(Request $request)
{
    $seniorId = session('senior_id');
    if (!$seniorId) {
        return redirect()->route('senior.login.form');
    }

    $request->validate([
        'action' => 'nullable|in:status,requirements,documents,events,help',
        'body'   => 'nullable|string|max:3000',
    ]);

    $answers = [
        'status' => 'Makikita ang application status sa My Applications o Status History. Pending ay naghihintay ng review, Interview ay may kailangang panayam, Rejected ay may dahilan sa history, at Approved ay aktibo na ang account.',
        'requirements' => 'Magkakaiba ang requirements depende sa serbisyo. Buksan ang Services page, piliin ang serbisyo, at tingnan ang Requirements bago mag-apply.',
        'documents' => 'Karaniwang kailangan ang valid ID at iba pang dokumentong nakalista sa Requirements ng napiling serbisyo.',
        'events' => 'Buksan ang Announcements page para makita ang mga abiso, events, schedule, lugar, at target na participants mula sa OSCA.',
        'help' => 'Maaari akong sumagot tungkol sa registration, application status, services, requirements, documents, health update, OSCA ID, at announcements.',
    ];

    return back()->with('assistant_answer', $answers[$request->input('action', 'help')] ?? $answers['help']);
}

    public function assistantDecisionSupport()
    {
        if (!session('senior_id')) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return response()->json([
            'answer' => 'OSCA personnel review assistance priority assessments. This assistant cannot show a DSS score or decide eligibility. Please review the official requirements on Services or ask OSCA about your application.',
            'links' => [
                ['label' => 'Buksan ang Services', 'url' => route('senior.services')],
                ['label' => 'My Applications', 'url' => route('senior.my_applications')],
            ],
        ]);
    }

/** Compose new (choose To: role) OR open existing */
public function seniorChatCreate()
{
    return view('senior.chat.compose');
}
// Unread admin replies for this senior
public static function unreadChatCount(): int
{
    $seniorId = session('senior_id');
    if (!$seniorId) return 0;

    return \App\Models\ChatMessage::where('sender_type', 'admin')
        ->where('is_read', 0)
        ->whereHas('conversation', fn ($q) => $q->where('senior_id', $seniorId))
        ->count();
}
public function seniorChatIndex()
{
    $seniorId = session('senior_id');

    $conversations = \App\Models\Conversation::with('latestMessage')
        ->where('senior_id', $seniorId)
        ->orderByDesc('last_message_at')
        ->get();

    $conversation = null;

    return view('senior.chat.index', compact('conversations', 'conversation'));
}

public function seniorChatShow($id)
{
    $seniorId = session('senior_id');

    $conversations = \App\Models\Conversation::with('latestMessage')
        ->where('senior_id', $seniorId)
        ->orderByDesc('last_message_at')
        ->get();

    $conversation = \App\Models\Conversation::with('messages')
        ->where('id', $id)
        ->where('senior_id', $seniorId)
        ->firstOrFail();

    // PAREHONG view sa index (split layout)
    return view('senior.chat.index', compact('conversations', 'conversation'));
}

public function markSeniorChatMessagesRead($id)
{
    $seniorId = session('senior_id');
    $conversation = Conversation::where('id', $id)
        ->where('senior_id', $seniorId)
        ->firstOrFail();

    ChatMessage::where('conversation_id', $conversation->id)
        ->where('sender_type', 'admin')
        ->where('is_read', 0)
        ->update(['is_read' => 1]);

    return redirect()->route('senior.chat.show', [
        'id' => $conversation->id,
        'read_receipt' => 1,
    ]);
}

/** Senior sends first message (creates conversation if needed) */
public function seniorChatStore(Request $request)
{
    $request->validate([
        'recipient_role' => 'required|in:head_admin,encoder,staff,barangay_admin,federation_president',
        'body'           => 'required|string|max:5000',
    ]);

    $seniorId = session('senior_id');

    // Reuse same role thread if exists; else create
    $conversation = Conversation::firstOrCreate(
        [
            'senior_id'      => $seniorId,
            'recipient_role' => $request->recipient_role,
        ],
        [
            'last_message_at' => now(),
        ]
    );

    ChatMessage::create([
        'conversation_id' => $conversation->id,
        'sender_type'     => 'senior',
        'sender_id'       => $seniorId,
        'body'            => $request->body,
        'is_read'         => 0,
        'created_at'      => now(),
    ]);

    $conversation->update(['last_message_at' => now()]);

    return redirect()
        ->route('senior.chat.show', $conversation->id)
        ->with('success', 'Message sent.');
}

/** Senior open thread + reply */

public function seniorChatReply(Request $request, $id)
{
    $request->validate(['body' => 'required|string|max:5000']);

    $seniorId = session('senior_id');

    $conversation = Conversation::where('id', $id)
        ->where('senior_id', $seniorId)
        ->firstOrFail();

    ChatMessage::create([
        'conversation_id' => $conversation->id,
        'sender_type'     => 'senior',
        'sender_id'       => $seniorId,
        'body'            => $request->body,
        'is_read'         => 0,
        'created_at'      => now(),
    ]);

    $conversation->update(['last_message_at' => now()]);

    return back()->with('success', 'Message sent.');
}
    /**
     * Payouts the senior can still claim: open releases not claimed yet, and No Show entries with an
     * announced follow-up collection. Each one carries the representative authorization form link.
     */
    private function pendingPayouts(int $seniorId): \Illuminate\Support\Collection
    {
        $open = DB::table('allowances')
            ->join('allowance_releases', 'allowance_releases.id', '=', 'allowances.allowance_release_id')
            ->where('allowances.senior_id', $seniorId)
            ->where('allowances.status', 'Not Yet Claimed')
            ->where('allowance_releases.archived', 0)
            ->where(fn ($q) => $q->whereNull('allowance_releases.approval_status')->orWhere('allowance_releases.approval_status', 'approved'))
            ->orderBy('allowance_releases.date_released')
            ->get(['allowances.id', 'allowances.amount', 'allowance_releases.title', 'allowance_releases.date_released as date'])
            ->map(fn ($row) => ['id' => (int) $row->id, 'title' => $row->title, 'amount' => (float) $row->amount, 'date' => $row->date, 'time' => null, 'venue' => null, 'follow_up' => false]);

        $followUps = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('pension_no_show_schedule_beneficiaries')) {
            $followUps = DB::table('pension_no_show_schedule_beneficiaries as members')
                ->join('pension_no_show_schedules as schedules', 'schedules.id', '=', 'members.schedule_id')
                ->join('allowances', 'allowances.id', '=', 'members.allowance_id')
                ->join('allowance_releases', 'allowance_releases.id', '=', 'allowances.allowance_release_id')
                ->where('allowances.senior_id', $seniorId)
                ->where('allowances.status', 'No Show')
                ->whereNotNull('schedules.federation_forwarded_at')
                ->whereDate('schedules.scheduled_date', '>=', today()->toDateString())
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('pension_no_show_follow_up_claims as claims')->whereColumn('claims.allowance_id', 'allowances.id'))
                ->orderBy('schedules.scheduled_date')
                ->get(['allowances.id', 'allowances.amount', 'allowance_releases.title', 'schedules.scheduled_date as date', 'schedules.scheduled_time as time', 'schedules.venue'])
                ->map(fn ($row) => ['id' => (int) $row->id, 'title' => $row->title, 'amount' => (float) $row->amount, 'date' => $row->date, 'time' => $row->time, 'venue' => $row->venue, 'follow_up' => true]);
        }

        // Unclaimed after the follow-up: held at the OSCA Office until claimed, any office day.
        $held = \App\Services\PensionHeldAtOffice::ready()
            ? \App\Services\PensionHeldAtOffice::query()->where('allowances.senior_id', $seniorId)
                ->get(['allowances.id', 'allowances.amount', 'releases.title', 'consolidations.reviewed_at as date'])
                ->map(fn ($row) => ['id' => (int) $row->id, 'title' => $row->title, 'amount' => (float) $row->amount, 'date' => $row->date, 'time' => null, 'venue' => null, 'follow_up' => false, 'held' => true])
            : collect();

        return $open->concat($followUps)->concat($held)->unique('id')->values();
    }

    public function dashboard()
    {
        $senior_id = session('senior_id');
        if (!$senior_id) return redirect()->route('senior.login.form');

        $senior = DB::table('seniors')->where('id',$senior_id)->first();
        $barangay = DB::table('barangays')->where('id',$senior->barangay_id)->first();

        $middle = !empty($senior->middle_name) ? $senior->middle_name.' ' : '';
        $full_name = $senior->first_name.' '.$middle.$senior->last_name;
        $barangay_name = $barangay ? $barangay->name : 'N/A';

        $catalog = $this->seniorServiceCatalog($senior);
        $total_services = collect($catalog)->where('eligible', true)->count();
        $total_applications = DB::table('service_applications')->where('senior_id',$senior_id)->count();
        $total_announcements = $this->seniorAnnouncementsQuery()->count();

        $seniorNotifications = Notification::where('recipient_type', 'senior')
            ->where('recipient_id', $senior_id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $unreadNotificationsCount = $seniorNotifications->where('is_read', false)->count();

        $latest_ann = $this->seniorAnnouncementsQuery()
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->first();

        $latest_status_log = DB::table('senior_status_logs')
            ->where('senior_id', $senior_id)
            ->orderByDesc('created_at')
            ->first();

        $healthHistory = DB::table('senior_health_updates')
            ->where('senior_id', $senior_id)
            ->orderByDesc('submitted_at')
            ->take(3)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'Health',
                    'title' => 'Health Update',
                    'date' => $item->submitted_at,
                    'detail' => 'Updated · ' . ($item->weight_kg ? $item->weight_kg . ' kg' : 'No weight'),
                ];
            });

        $eventHistory = DB::table('events')
            ->where('approval_status', 'approved')
            ->where('archived', 0)
            ->where(function ($query) {
                $query->whereIn('target_audience', ['Seniors', 'Panglahatan', 'All'])
                    ->orWhereNull('target_audience')
                    ->orWhere('target_audience', 'like', '%Seniors%')
                    ->orWhere('target_audience', 'like', '%Panglahatan%');
            })
            ->where(function ($query) use ($senior) {
                $query->whereNotExists(function ($subquery) {
                    $subquery->select(DB::raw(1))
                        ->from('event_barangays')
                        ->whereColumn('event_barangays.event_id', 'events.id');
                });
                if (!empty($senior->barangay_id)) {
                    $query->orWhereExists(function ($subquery) use ($senior) {
                        $subquery->select(DB::raw(1))
                            ->from('event_barangays')
                            ->whereColumn('event_barangays.event_id', 'events.id')
                            ->where('event_barangays.barangay_id', $senior->barangay_id);
                    });
                }
            })
            ->orderByDesc('date')
            ->take(3)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'Events',
                    'title' => $item->title,
                    'date' => $item->date,
                    'detail' => $item->description ?: 'Community event for seniors',
                ];
            });

        $announcementHistory = $this->seniorAnnouncementsQuery()
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->take(3)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'Announcements',
                    'title' => $item->title ?: $item->purpose,
                    'date' => $item->date,
                    'detail' => $item->purpose ?: $item->title,
                ];
            });

        $claimedAllowances = DB::table('allowances')
            ->where('senior_id', $senior_id)
            ->orderByDesc('claimed_at')
            ->orderByDesc('date_released')
            ->take(3)
            ->get()
            ->map(function ($item) {
                $amount = $item->amount ?? 0;
                $type = $item->assistance_type ?? 'Allowance';
                $status = $item->status ?? 'Not Yet Claimed';

                return [
                    'type' => 'Allowances',
                    'title' => $status === 'Claimed' ? 'Claimed Allowance' : 'Allowance Record',
                    'date' => $item->claimed_at ?: $item->date_released,
                    'detail' => trim($type . ' · ₱' . number_format((float) $amount, 2) . ' · ' . $status)
                        ?: 'Allowance record',
                ];
            });

        $historyItems = collect([])
            ->merge($healthHistory)
            ->merge($eventHistory)
            ->merge($announcementHistory)
            ->merge($claimedAllowances)
            ->sortByDesc(fn ($item) => $item['date'] ?? now()->toDateTimeString())
            ->take(8)
            ->values();

        $progress = $this->seniorProgress($senior);

        // Home page (new look): two latest notices, what the senior received, and the next date for them.
        $latestAnnouncements = $this->seniorAnnouncementsQuery()->orderByDesc('date')->orderByDesc('id')->take(2)->get();
        $receivedAid = rescue(fn () => DB::table('allowances')
            ->leftJoin('allowance_releases', 'allowance_releases.id', '=', 'allowances.allowance_release_id')
            ->where('allowances.senior_id', $senior_id)
            ->where('allowances.status', 'Claimed')
            ->orderByDesc('allowances.claimed_at')
            ->take(5)
            ->get(['allowance_releases.title as release_title', 'allowances.assistance_type', 'allowances.amount', 'allowances.claimed_at', 'allowances.date_released', 'allowances.remarks'])
            ->map(fn ($row) => [
                'type' => $row->release_title ?: ($row->assistance_type ?: 'Allowance'),
                'date' => $row->claimed_at ?: $row->date_released,
                'note' => $row->amount ? '₱' . number_format((float) $row->amount, 2) : ($row->remarks ?: '—'),
            ])
            ->concat(DB::table('service_applications')->where('senior_id', $senior_id)->where('step_status', 'Claimed')
                ->orderByDesc('updated_at')->take(5)->get(['service_name', 'updated_at'])
                ->map(fn ($row) => ['type' => $row->service_name, 'date' => $row->updated_at, 'note' => 'Claimed']))
            ->sortByDesc('date')->take(5)->values(), collect(), false);
        $pendingPayouts = rescue(fn () => $this->pendingPayouts((int) $senior_id), collect(), false);
        $nextSchedule = rescue(fn () => \App\Services\CalendarFeed::forSenior($senior, today(), today()->addDays(90))
            ->reject(fn ($item) => $item['type'] === 'birthday')
            ->sortBy(fn ($item) => $item['date'] . ' ' . ($item['time'] ?? ''))
            ->first(), null, false);

        return view('senior.dashboard', compact(
            'latestAnnouncements', 'receivedAid', 'nextSchedule', 'pendingPayouts',
            'progress',
            'senior','barangay','full_name','barangay_name',
            'total_services','total_applications','total_announcements','latest_ann',
            'latest_status_log','historyItems','catalog','seniorNotifications','unreadNotificationsCount'
        ));
    }

    /** OSCA ID steps, active applications and anything waiting on the senior, for the dashboard. */
    private function seniorProgress($senior): array
    {
        $steps = ['Approved', 'ID being prepared', 'Ready for pickup', 'Collected'];
        $handoff = \Illuminate\Support\Facades\Schema::hasTable('senior_id_handoffs')
            ? DB::table('senior_id_handoffs')->where('senior_id', $senior->id)->first()
            : null;
        // A claimed ID Replacement also means the senior already holds an OSCA ID card.
        $claimedReplacement = DB::table('service_applications')
            ->where('senior_id', $senior->id)
            ->where('service_slug', 'id_replacement')
            ->where('step_status', 'Claimed')
            ->exists();
        [$current, $message, $tone] = match (true) {
            ($handoff && !empty($handoff->collected_at)) || $claimedReplacement => [4, 'You already have your OSCA ID.', 'tone-green'],
            $handoff && !empty($handoff->id_ready_at) => [2, 'Your OSCA ID is ready. Get it from your Barangay.', 'tone-gold'],
            (bool) $handoff => [1, 'OSCA is preparing your ID.', 'tone-teal'],
            // An ID number with no issuance record came from the OSCA records: the senior already holds the card.
            filled($senior->osca_id_no ?? null) => [4, 'You already have your OSCA ID.', 'tone-green'],
            default => [1, 'OSCA will prepare your ID next.', 'tone-teal'],
        };

        $hasDocumentColumns = \Illuminate\Support\Facades\Schema::hasColumn('service_applications', 'document_request');
        $applications = DB::table('service_applications')
            ->where('senior_id', $senior->id)
            ->whereNotIn('step_status', ['Claimed', 'Rejected'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $documentRequests = $hasDocumentColumns
            ? $applications->filter(fn ($app) => filled($app->document_request) && empty($app->document_request_fulfilled_at))->values()
            : collect();
        $pendingProfileChange = \Illuminate\Support\Facades\Schema::hasTable('senior_profile_change_requests')
            && DB::table('senior_profile_change_requests')->where('senior_id', $senior->id)->where('status', 'pending')->exists();

        return [
            'id' => ['steps' => $steps, 'current' => $current, 'message' => $message, 'tone' => $tone],
            'applications' => $applications,
            'document_requests' => $documentRequests,
            'pending_profile_change' => $pendingProfileChange,
            'todo' => $this->seniorTodo($senior, $documentRequests, $pendingProfileChange,
                $handoff && !empty($handoff->id_ready_at) && empty($handoff->collected_at)),
        ];
    }

    /**
     * "Kailangan mong gawin" on the senior Home, most urgent first: what the senior has to do or bring.
     * Each item: tone (red / gold / teal / green), icon, title, detail, link, link label.
     */
    private function seniorTodo($senior, $documentRequests, bool $pendingProfileChange, bool $idReady): array
    {
        $todo = [];
        foreach ($documentRequests as $app) {
            $todo[] = ['tone' => 'tone-red', 'icon' => 'bi-file-earmark-arrow-up-fill',
                'title' => __('A document is needed for your application') . ': ' . $app->service_name,
                'detail' => (string) $app->document_request,
                'url' => route('senior.my_applications') . '#application-' . $app->id, 'label' => __('Upload now')];
        }

        if (($senior->status ?? null) === 'Interview') {
            $todo[] = ['tone' => 'tone-teal', 'icon' => 'bi-people-fill', 'title' => __('Interview needed'),
                'detail' => !empty($senior->interview_at)
                    ? __('Schedule') . ': ' . \Carbon\Carbon::parse($senior->interview_at)->format('F d, Y g:i A')
                    : __('Your registration needs an interview before approval. Visit the OSCA office for the schedule.'),
                'url' => null, 'label' => null];
        }

        if ($idReady) {
            $todo[] = ['tone' => 'tone-gold', 'icon' => 'bi-person-vcard-fill', 'title' => __('Your OSCA ID is ready. Get it from your Barangay.'),
                'detail' => __('Bring a valid ID when you get it.'), 'url' => null, 'label' => null];
        }

        $active = DB::table('service_applications')->where('senior_id', $senior->id)
            ->whereIn('step_status', ['Ready for Pickup', 'Scheduled'])->orderBy('created_at')->get();
        $batches = collect();
        if (\Illuminate\Support\Facades\Schema::hasColumn('service_applications', 'payout_batch_id')
            && \Illuminate\Support\Facades\Schema::hasTable('incentive_payout_batches')) {
            $ids = $active->pluck('payout_batch_id')->filter()->unique();
            $batches = $ids->isEmpty() ? collect() : DB::table('incentive_payout_batches')->whereIn('id', $ids)->get()->keyBy('id');
        }
        foreach ($active as $app) {
            $link = route('senior.my_applications') . '#application-' . $app->id;
            if ($app->step_status === 'Ready for Pickup') {
                $todo[] = ['tone' => 'tone-green', 'icon' => 'bi-bag-check-fill', 'title' => __('Ready for pickup') . ': ' . $app->service_name,
                    'detail' => __('Bring your OSCA ID.'), 'url' => $link, 'label' => __('View')];
                continue;
            }
            $batch = $batches[$app->payout_batch_id ?? 0] ?? null;
            if ($batch && \Carbon\Carbon::parse($batch->payout_date)->gte(today())) {
                $todo[] = ['tone' => 'tone-green', 'icon' => 'bi-calendar-check-fill', 'title' => __('Payout') . ': ' . $app->service_name,
                    'detail' => \Carbon\Carbon::parse($batch->payout_date)->format('M d, Y') . ($batch->payout_time ? ', ' . $batch->payout_time : '') . ' · ' . $batch->venue,
                    'url' => $link, 'label' => __('View')];
            }
        }

        if (\App\Services\SeniorHealthFlags::checkIsDue($senior)) {
            $todo[] = ['tone' => 'tone-gold', 'icon' => 'bi-heart-pulse-fill', 'title' => __('Your Health Check'),
                'detail' => __('Answer a few questions about your health this quarter.'),
                'url' => route('senior.health_profile'), 'label' => __('Open')];
        }

        if ($pendingProfileChange) {
            $todo[] = ['tone' => 'tone-teal', 'icon' => 'bi-hourglass-split', 'title' => __('Your new contact details are waiting for approval'),
                'detail' => __('OSCA will update your record once it is approved.'), 'url' => null, 'label' => null];
        }

        return $todo;
    }

    // Profile
   public function profile()
    {
        $senior_id = session('senior_id');
        if (!$senior_id) return redirect()->route('senior.login.form');

        $senior = DB::table('seniors')->where('id',$senior_id)->first();
        $barangay = DB::table('barangays')->where('id',$senior->barangay_id)->first();
        $barangay_name = $barangay->name ?? 'N/A';

        $sitio_zone = DB::table('sitio_zones')->where('id', $senior->sitio_zone_id)->first();

        $middle = !empty($senior->middle_name) ? $senior->middle_name.' ' : '';
        $full_name = $senior->first_name.' '.$middle.$senior->last_name;

        $illnesses = DB::table('senior_illnesses')->where('senior_id', $senior_id)->get();
        $assistances = DB::table('senior_assistances')->where('senior_id', $senior_id)->get();
        $documents = DB::table('senior_documents')->where('senior_id', $senior_id)->orderByDesc('id')->get();
        $documentTypes = \App\Services\RequirementDocuments::libraryTypes();
        $idTypes = \App\Services\RequirementDocuments::idTypes();

        $pendingChange = \Illuminate\Support\Facades\Schema::hasTable('senior_profile_change_requests')
            ? DB::table('senior_profile_change_requests')->where('senior_id', $senior_id)->latest('updated_at')->first()
            : null;

        return view('senior.profile', compact(
            'senior', 'barangay', 'barangay_name', 'sitio_zone', 'full_name',
            'illnesses', 'assistances', 'documents', 'pendingChange', 'documentTypes', 'idTypes'
        ));
    }

    /** The senior adds an ID or document to the library; services use it without a new upload. */
    public function uploadDocument(Request $request)
    {
        $seniorId = (int) session('senior_id');
        if (!$seniorId) return redirect()->route('senior.login.form');

        $docs = \App\Services\RequirementDocuments::class;
        $types = $docs::libraryTypes();
        // A card needs its back, unless the front is a PDF that holds both sides.
        $front = $request->file('document');
        $needsBack = $docs::hasBack((string) $request->input('doc_kind'), $request->input('id_type'))
            && !($front instanceof \Illuminate\Http\UploadedFile && $docs::isPdf($front));
        $data = $request->validate([
            'doc_kind' => ['required', \Illuminate\Validation\Rule::in(array_keys($types))],
            'id_type' => ['nullable', 'required_if:doc_kind,Valid ID', \Illuminate\Validation\Rule::in($docs::idTypes())],
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'document_back' => [$needsBack ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'document_quality' => 'nullable|string|max:40',
            'id_number' => 'nullable|string|max:40',
            'id_expiry' => 'nullable|string|max:10',
            'osca_id_issued_on' => [$issuedNeeded = (self::isOscaIdCard((string) $request->input('doc_kind'), $request->input('id_type')) && self::oscaIdDateMissing($seniorId)) ? 'required' : 'nullable', 'date', 'before_or_equal:today', 'after:1990-01-01'],
        ], [
            'osca_id_issued_on.required' => 'Ilagay ang Date Issued na nakasulat sa iyong OSCA ID.',
            'osca_id_issued_on.before_or_equal' => 'Hindi puwedeng lampas sa araw na ito ang Date Issued.',
            'osca_id_issued_on.date' => 'Hindi tamang petsa ang Date Issued.',
            'document_back.required' => 'Kailangan din ang likod ng ID (back).',
            'doc_kind.required' => 'Piliin kung anong document ito.',
            'id_type.required_if' => 'Piliin kung anong klase ng ID ito.',
            'document.required' => 'Pumili o kumuha muna ng litrato ng document.',
            'document.mimes' => 'PDF, JPG o PNG lamang ang tinatanggap.',
            'document.max' => 'Hanggang 10 MB lamang ang file.',
        ]);

        $docType = $data['doc_kind'] === 'Valid ID'
            ? 'Valid ID' . \App\Services\RequirementDocuments::SUBTYPE_SEPARATOR . $data['id_type']
            : $data['doc_kind'];
        // The same ID number on another account, or an expired ID, is refused.
        $isId = $data['doc_kind'] === 'Valid ID';
        if ($isId && ($problem = \App\Services\IdNumbers::problem($data['id_number'] ?? null, $data['id_expiry'] ?? null, $data['id_type'], $seniorId))) {
            return redirect()->route('senior.profile')->withErrors(['id_number' => $problem])->withInput($request->except(['document', 'document_back']));
        }
        $saved = 0;
        foreach (['document' => $docType, 'document_back' => $docType . $docs::BACK_SUFFIX] as $field => $type) {
            $file = $request->file($field);
            if (!$file) {
                continue;
            }
            $path = \App\Services\SeniorFiles::store($file, 'documents');
            $front = $field === 'document';
            if ($docs::addToLibrary($seniorId, $type, $path, $file, $front ? ($data['document_quality'] ?? null) : null,
                $front && $isId ? ($data['id_number'] ?? null) : null, $front && $isId ? ($data['id_expiry'] ?? null) : null)) {
                $saved++;
            } else {
                // Same file already saved: nothing new is kept.
                \Illuminate\Support\Facades\Storage::disk(\App\Services\SeniorFiles::DISK)->delete($path);
            }
        }

        // The Date Issued on the senior's card goes on the digital ID. Once recorded, only OSCA or the Barangay changes it.
        if ($issuedNeeded && !empty($data['osca_id_issued_on'])) {
            self::recordOscaIdDate($seniorId, $data['osca_id_issued_on'], 'Senior uploaded a copy of the OSCA ID with Date Issued');
        }

        return redirect()->route('senior.profile')->with('status', $saved
            ? 'Naidagdag sa iyong documents ang ' . $docType . '. Ito na ang gagamitin sa susunod mong pag-apply.'
            : 'Nasa iyong documents na ang file na ito, kaya hindi na inulit.');
    }

    /** Saved as an OSCA ID copy: the "OSCA ID" document, or a valid ID of the kind "Senior Citizens ID (OSCA)". */
    public const OSCA_ID_CARD_TYPE = 'Senior Citizens ID (OSCA)';

    public static function isOscaIdCard(string $kind, ?string $idType = null): bool
    {
        return $kind === 'OSCA ID' || ($kind === 'Valid ID' && $idType === self::OSCA_ID_CARD_TYPE);
    }

    /** The senior already gave a copy of the OSCA ID (at registration or in My Documents). */
    public static function hasOscaIdCopy(int $seniorId): bool
    {
        return DB::table('senior_documents')->where('senior_id', $seniorId)
            ->whereIn('doc_type', ['OSCA ID', 'Valid ID' . \App\Services\RequirementDocuments::SUBTYPE_SEPARATOR . self::OSCA_ID_CARD_TYPE])
            ->exists();
    }

    /** The copy is saved but its Date Issued is not: the senior types only the date. */
    public function saveOscaIdDate(Request $request)
    {
        $seniorId = (int) session('senior_id');
        if (!$seniorId) return redirect()->route('senior.login.form');
        if (!self::oscaIdDateMissing($seniorId) || !self::hasOscaIdCopy($seniorId)) {
            return redirect()->route('senior.profile');
        }

        $data = $request->validate([
            'osca_id_issued_on' => ['required', 'date', 'before_or_equal:today', 'after:1990-01-01'],
        ], [
            'osca_id_issued_on.required' => 'Ilagay ang Date Issued na nakasulat sa iyong OSCA ID.',
            'osca_id_issued_on.before_or_equal' => 'Hindi puwedeng lampas sa araw na ito ang Date Issued.',
            'osca_id_issued_on.date' => 'Hindi tamang petsa ang Date Issued.',
        ]);
        self::recordOscaIdDate($seniorId, $data['osca_id_issued_on'], 'Senior entered the Date Issued of the OSCA ID copy already saved:');

        return redirect()->route('senior.profile')->with('status', 'Na-save ang Date Issued. Itutugma ito ng OSCA o ng Barangay sa kopya ng iyong OSCA ID.');
    }

    /** Saves the senior's Date Issued once; the Encoder or Barangay compares it with the copy (to-do "Date Issued to check"). */
    private static function recordOscaIdDate(int $seniorId, string $date, string $logText): void
    {
        DB::table('seniors')->where('id', $seniorId)->whereNull('osca_id_issued_on')->update(['osca_id_issued_on' => $date]
            + (\Illuminate\Support\Facades\Schema::hasColumn('seniors', 'osca_id_issued_on_to_check') ? ['osca_id_issued_on_to_check' => true] : []));
        rescue(fn () => app(\App\Services\AuditLogService::class)->log('osca_id_issued_on_recorded', 'senior', $seniorId, null,
            $logText . ' ' . \Carbon\Carbon::parse($date)->format('M d, Y') . '.'), null, false);
    }

    /** The senior has an OSCA ID number but no Date Issued recorded for it yet. */
    public static function oscaIdDateMissing(int $seniorId): bool
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('seniors', 'osca_id_issued_on')) {
            return false;
        }
        $senior = DB::table('seniors')->where('id', $seniorId)->first();

        return $senior && filled($senior->osca_id_no ?? null) && \App\Services\SeniorDigitalId::issuedOn($senior) === null;
    }

    public function accountSettings()
    {
        $seniorId = session('senior_id');
        if (!$seniorId) return redirect()->route('senior.login.form');

        $senior = DB::table('seniors')->where('id', $seniorId)->first();
        $devices = \App\Services\SeniorDeviceSessions::forSenior((int) $seniorId, (int) session(\App\Services\SeniorDeviceSessions::SESSION_KEY, 0));
        $notices = \App\Services\SeniorNoticeSettings::of($senior);
        $noticesReady = \App\Services\SeniorNoticeSettings::ready();
        $smsOn = \App\Services\SmsService::enabled();

        return view('senior.account_settings', compact('senior', 'devices', 'notices', 'noticesReady', 'smsOn'));
    }

    /** Account Settings: sign out one other phone or computer. */
    public function signOutDevice(int $deviceId)
    {
        $seniorId = (int) session('senior_id');
        if ($deviceId === (int) session(\App\Services\SeniorDeviceSessions::SESSION_KEY, 0)) {
            return back()->withErrors(['device' => __('To sign out this device, use Sign Out in the menu.')]);
        }
        if (!\App\Services\SeniorDeviceSessions::revoke($seniorId, $deviceId)) {
            return back()->withErrors(['device' => __('That device is already signed out.')]);
        }
        app(AuditLogService::class)->log('senior_device_signed_out', 'senior', $seniorId, null, 'Senior signed out one of their devices.');

        return back()->with('status', __('The device was signed out.'));
    }

    /** Account Settings: sign out every device except this one. */
    public function signOutOtherDevices()
    {
        $seniorId = (int) session('senior_id');
        $count = \App\Services\SeniorDeviceSessions::revokeOthers($seniorId, (int) session(\App\Services\SeniorDeviceSessions::SESSION_KEY, 0));
        if ($count > 0) {
            app(AuditLogService::class)->log('senior_device_signed_out', 'senior', $seniorId, null, "Senior signed out {$count} other device(s).");
        }

        return back()->with('status', $count > 0 ? __('The other devices were signed out.') : __('No other device is signed in.'));
    }

    /** Account Settings: also get general notices by email and SMS, or not. */
    public function updateNoticeSettings(Request $request)
    {
        $seniorId = (int) session('senior_id');
        if (!\App\Services\SeniorNoticeSettings::ready()) {
            return back();
        }

        DB::table('seniors')->where('id', $seniorId)->update([
            'notify_email' => $request->boolean('notify_email'),
            'notify_sms' => $request->boolean('notify_sms'),
            'updated_at' => now(),
        ]);
        app(AuditLogService::class)->log('senior_notice_settings_updated', 'senior', $seniorId, null,
            'Email notices ' . ($request->boolean('notify_email') ? 'on' : 'off') . ', SMS notices ' . ($request->boolean('notify_sms') ? 'on' : 'off') . '.');

        return back()->with('status', __('Your notification settings are saved.'));
    }

    /** Account Settings: a copy of the senior's own records, as one page they can open, keep or print. */
    public function downloadMyData()
    {
        $seniorId = (int) session('senior_id');
        $data = app(\App\Services\SeniorDataExport::class)->build($seniorId);
        app(AuditLogService::class)->log('senior_data_downloaded', 'senior', $seniorId, null, 'Senior downloaded a copy of their data.');

        $html = view('senior.my_data_export', $data)->render();
        $file = 'seniorcare-my-data-' . now()->format('Y-m-d') . '.html';

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $file . '"',
        ]);
    }

    public function updateAccountPassword(Request $request)
    {
        $seniorId = session('senior_id');
        if (!$seniorId) return redirect()->route('senior.login.form');

        $request->validate([
            'current_password' => 'required|string',
            'new_password' => \App\Services\SeniorPassword::rules(),
        ], \App\Services\SeniorPassword::messages('new_password'));

        $senior = DB::table('seniors')->where('id', $seniorId)->first();
        if (!$senior || !Hash::check($request->current_password, $senior->password)) {
            return back()->withErrors(['current_password' => 'Mali ang kasalukuyang password.']);
        }

        DB::table('seniors')->where('id', $seniorId)->update([
            'password' => Hash::make($request->new_password),
            'updated_at' => now(),
        ]);
        // A new password also signs out the other phones and computers.
        \App\Services\SeniorDeviceSessions::revokeOthers((int) $seniorId, (int) session(\App\Services\SeniorDeviceSessions::SESSION_KEY, 0));

        return back()->with('status', 'Matagumpay na napalitan ang iyong password. Na-sign out na rin ang ibang device.');
    }

    public function editProfileForm()
    {
        $senior_id = session('senior_id');
        if (!$senior_id) return redirect()->route('senior.login.form');

        $senior = DB::table('seniors')->where('id', $senior_id)->first();
        $barangays = DB::table('barangays')->orderBy('name')->get();
        $sitioZones = DB::table('sitio_zones')->where('barangay_id', $senior->barangay_id)->get();

        return view('senior.profile_edit', compact('senior', 'barangays', 'sitioZones'));
    }

    public function updateProfile(Request $request)
    {
        $senior_id = session('senior_id');
        if (!$senior_id) return redirect()->route('senior.login.form');

        $request->validate([
            'email'          => 'required|email|unique:seniors,email,'.$senior_id,
            'phone'          => 'required|string|max:50',
            'barangay_id'    => 'required|exists:barangays,id',
            'sitio_zone_id'  => 'required|exists:sitio_zones,id',
            'weight_kg'      => 'nullable|numeric|min:1|max:400',
            'height_in'      => 'nullable|numeric|min:1|max:120',
            'skills'         => 'nullable|string|max:255',
            'language_used'  => 'nullable|string|max:255',
            'receives_pension' => 'nullable|string',
            'pension_source'   => 'nullable|string|max:255',
            'org_affiliated'   => 'nullable|string|max:255',
            'org_position'     => 'nullable|string|max:100',
            'new_password'     => array_merge(['nullable'], array_values(array_diff(\App\Services\SeniorPassword::rules(), ['required']))),
        ], \App\Services\SeniorPassword::messages('new_password'));

        $data = $request->only(array_merge(array_keys(SeniorSelfServiceController::CONTACT_FIELDS), [
            'weight_kg', 'height_in', 'skills', 'language_used', 'receives_pension', 'pension_source', 'org_affiliated', 'org_position',
        ]));
        $data['password_hash'] = $request->filled('new_password') ? Hash::make($request->new_password) : null;

        // A new email or mobile number is confirmed with a code sent to it before the change is sent to OSCA.
        $current = DB::table('seniors')->where('id', $senior_id)->first(['email', 'phone', 'first_name']);
        $checks = [];
        if (\App\Services\Otp::enabled('contact_change')) {
            $newEmail = mb_strtolower(trim((string) $request->email));
            if ($newEmail !== mb_strtolower(trim((string) $current->email)) && \App\Services\Otp::emailAvailable()) {
                $checks['email'] = $newEmail;
            }
            $newPhone = \App\Services\SmsService::normalize($request->phone);
            if ($newPhone && $newPhone !== \App\Services\SmsService::normalize($current->phone) && \App\Services\Otp::smsAvailable()) {
                $checks['sms'] = (string) $request->phone;
            }
        }
        if ($checks) {
            foreach ($checks as $channel => $destination) {
                $sent = \App\Services\Otp::send('contact_change', "senior:{$senior_id}:{$channel}", $channel, $destination, (string) $current->first_name);
                if (!$sent['ok'] && $sent['wait'] === 0) {
                    return back()->withInput()->withErrors([$channel === 'email' ? 'email' : 'phone' => $sent['message']]);
                }
            }
            session(['contact_change' => ['data' => $data, 'checks' => $checks, 'at' => now()->getTimestamp()]]);

            return redirect()->route('senior.profile.verify_contact');
        }

        return $this->applyProfileUpdate((int) $senior_id, $data);
    }

    /** The code page for a new email or mobile number. */
    public function showContactCode()
    {
        $pending = $this->pendingContactChange();
        if (!$pending) {
            return redirect()->route('senior.profile.edit')->with('status', __('The time ran out. Save your details again to get a new code.'));
        }
        $codes = [];
        foreach ($pending['checks'] as $channel => $destination) {
            $codes[] = [
                'name' => 'code_' . $channel,
                'label' => ($channel === 'email' ? 'Code na ipinadala sa email ' : 'Code na ipinadala sa numerong ') . \App\Services\Otp::mask($channel, $channel === 'sms' ? (string) \App\Services\SmsService::normalize($destination) : $destination),
            ];
        }

        return view('auth.otp_verify', [
            'lang' => 'fil',
            'kicker' => 'MY PROFILE',
            'title' => 'I-verify ang bagong contact details',
            'intro' => 'Para matiyak na sa iyo ang bagong ' . (count($codes) > 1 ? 'email at numero' : (isset($pending['checks']['email']) ? 'email' : 'numero')) . ', ilagay ang 6-digit na code na ipinadala roon. Pagkatapos nito, ipapadala sa OSCA ang pagbabago para aprubahan.',
            'action' => route('senior.profile.verify_contact.submit'),
            'resend' => route('senior.profile.verify_contact.resend'),
            'codes' => $codes,
            'wait' => \App\Http\Controllers\SeniorLoginController::secondsBeforeResend('contact_change', 'senior:' . session('senior_id') . ':' . array_key_first($pending['checks'])),
            'remember' => false,
            'extra' => null,
            'backUrl' => route('senior.profile.edit', [], false),
            'backLabel' => 'Bumalik sa profile',
        ]);
    }

    public function verifyContactCode(Request $request)
    {
        $pending = $this->pendingContactChange();
        $seniorId = (int) session('senior_id');
        if (!$pending) {
            return redirect()->route('senior.profile.edit')->with('status', __('The time ran out. Save your details again to get a new code.'));
        }

        $passed = [];
        foreach ($pending['checks'] as $channel => $destination) {
            $result = \App\Services\Otp::verify('contact_change', "senior:{$seniorId}:{$channel}", $request->input('code_' . $channel), $channel, $destination, false);
            if (!$result['ok']) {
                if ($result['locked']) {
                    session()->forget('contact_change');

                    return redirect()->route('senior.profile.edit')->withErrors([$channel === 'email' ? 'email' : 'phone' => $result['message']]);
                }

                return back()->withErrors(['code_' . $channel => ($channel === 'email' ? 'Email: ' : 'Numero: ') . $result['message']]);
            }
            $passed[] = $result['row']->id;
        }
        array_map([\App\Services\Otp::class, 'consume'], $passed);
        session()->forget('contact_change');

        return $this->applyProfileUpdate($seniorId, $pending['data'], true);
    }

    public function resendContactCode()
    {
        $pending = $this->pendingContactChange();
        $seniorId = (int) session('senior_id');
        if (!$pending) {
            return redirect()->route('senior.profile.edit')->with('status', __('The time ran out. Save your details again to get a new code.'));
        }
        $name = (string) DB::table('seniors')->where('id', $seniorId)->value('first_name');
        foreach ($pending['checks'] as $channel => $destination) {
            $result = \App\Services\Otp::send('contact_change', "senior:{$seniorId}:{$channel}", $channel, $destination, $name);
            if (!$result['ok']) {
                return back()->withErrors(['code_' . $channel => $result['message']]);
            }
        }
        session(['contact_change.at' => now()->getTimestamp()]);

        return back()->with('status', 'Nagpadala ng bagong code.');
    }

    private function pendingContactChange(): ?array
    {
        $pending = session('contact_change');
        if (!is_array($pending) || now()->getTimestamp() - (int) ($pending['at'] ?? 0) > \App\Services\Otp::TTL_MINUTES * 60) {
            session()->forget('contact_change');

            return null;
        }

        return $pending;
    }

    /** Saves the profile form; email, phone, barangay and sitio change only after the Encoder approves them. */
    private function applyProfileUpdate(int $senior_id, array $data, bool $verified = false)
    {
        $queued = SeniorSelfServiceController::queueContactChanges($senior_id, array_intersect_key($data, SeniorSelfServiceController::CONTACT_FIELDS));
        $directContact = \Illuminate\Support\Facades\Schema::hasTable('senior_profile_change_requests')
            ? []
            : array_intersect_key($data, SeniorSelfServiceController::CONTACT_FIELDS);

        DB::table('seniors')->where('id', $senior_id)->update($directContact + [
            'weight_kg'        => $data['weight_kg'] ?? null,
            'height_in'        => $data['height_in'] ?? null,
            'skills'           => $data['skills'] ?? null,
            'language_used'    => $data['language_used'] ?? null,
            'receives_pension' => $data['receives_pension'] ?? null,
            'pension_source'   => ($data['receives_pension'] ?? null) === 'Oo' ? ($data['pension_source'] ?? null) : null,
            'org_affiliated'   => $data['org_affiliated'] ?? null,
            'org_position'     => $data['org_position'] ?? null,
            'updated_at'       => now(),
        ]);

        if (!empty($data['password_hash'])) {
            DB::table('seniors')->where('id', $senior_id)->update(['password' => $data['password_hash']]);
        }

        $status = $queued
            ? __('Your details were saved. The new contact details will apply once OSCA approves them.')
            : __('Your information was updated.');

        return redirect()->route('senior.profile')->with('status', $verified ? __('Verified.') . ' ' . $status : $status);
    }

    // Announcements
    public function announcements()
    {
        $senior_id = session('senior_id');
        if (!$senior_id) return redirect()->route('senior.login.form');

        $senior = DB::table('seniors')->where('id', $senior_id)->first();
        $barangay = $senior && !empty($senior->barangay_id)
            ? DB::table('barangays')->where('id', $senior->barangay_id)->first()
            : null;

        $announcements = $this->seniorAnnouncementsQuery()
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        return view('senior.announcements', compact('barangay', 'announcements'));
    }

    // Services + Application
        // Services + Application — services are hardcoded (config/osca_services.php)
    public function services(Request $request)
    {
        $senior_id = session('senior_id');
        if (!$senior_id) return redirect()->route('senior.login.form');

        $senior = DB::table('seniors')->where('id', $senior_id)->first();
        // The same form and rules for both pages; Financial Incentives only lists the incentives.
        $incentivesPage = $request->routeIs('senior.incentives');
        if ($request->isMethod('get') && !$incentivesPage && SeniorIncentives::isIncentive($request->query('apply'))) {
            return redirect()->route('senior.incentives', ['apply' => $request->query('apply')]);
        }
        $message = null; $message_type = null;
        $catalog = $this->seniorServiceCatalog($senior);

        if ($request->isMethod('post') && $request->filled('service_slug')) {
            $slug = $request->string('service_slug')->toString();

            // One slot per requirement; a slot may use the copy already in the senior's library.
            $request->validate([
                'requirement_files' => 'nullable|array',
                'requirement_files.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
                'use_library' => 'nullable|array',
            ], [
                'requirement_files.*.mimes' => 'PDF, JPG, JPEG, o PNG lamang ang tinatanggap na file.',
                'requirement_files.*.max' => 'Hanggang 10MB lamang ang bawat file.',
            ]);

            if (!isset($catalog[$slug]) && SeniorIncentives::isIncentive($slug)) {
                $message = "Hindi bukas ngayon ang pasahan para sa incentive na ito, o hindi ito para sa edad mo. Aabisuhan ka kapag binuksan ng OSCA.";
                $message_type = "warning";
            } elseif (!isset($catalog[$slug])) {
                $message = "Hindi nahanap ang serbisyong pinili.";
                $message_type = "danger";
            } elseif (!($catalog[$slug]['eligible'] ?? false)) {
                $message = $catalog[$slug]['ineligible_reason'] ?? "Hindi ka kwalipikado para sa serbisyong ito batay sa iyong edad o eligibility criteria.";
                $message_type = "warning";
            } else {
                $service = $catalog[$slug];
                // A used incentive stays used, even after it is claimed.
                $doneStatuses = SeniorIncentives::isIncentive($slug) ? ['Rejected'] : ['Rejected', 'Ready for Pickup', 'Claimed'];
                $hasActive = DB::table('service_applications')
                    ->where('senior_id', $senior_id)
                    ->where('service_slug', $slug)
                    ->whereNotIn('step_status', $doneStatuses)
                    ->exists();
                // Checked before anything is stored; new IDs and certificates also go to the library.
                [$storedFiles, $storedNames, $documentFlags] = $hasActive
                    ? [[], [], []]
                    : \App\Services\RequirementDocuments::collect($request, (int) $senior_id, $service['requirements'] ?? [], $service['requirement_rows'] ?? null);

                $applicationId = DB::transaction(function () use ($senior_id, $slug, $service, $doneStatuses) {
                    // Locked so a double submit cannot send the same application twice.
                    DB::table('seniors')->where('id', $senior_id)->lockForUpdate()->first();

                    $existing = DB::table('service_applications')
                        ->where('senior_id', $senior_id)
                        ->where('service_slug', $slug)
                        ->whereNotIn('step_status', $doneStatuses)
                        ->exists();

                    return $existing ? null : DB::table('service_applications')->insertGetId([
                        'senior_id'     => $senior_id,
                        'service_slug'  => $slug,
                        'service_name'  => $service['title'],
                        'status'        => 'Pending',
                        'step_status'   => 'Pending',
                        'applied_at'    => now(),
                        'updated_at'    => now(),
                        'created_at'    => now(),
                    ]);
                });

                if (!$applicationId) {
                    $message = "Ikaw ay may kasalukuyan pang aktibong aplikasyon sa serbisyong ito.";
                    $message_type = "warning";
                } else {
                    // Required originals are handed in at the office; each stays on the list until received.
                    $officeOriginals = \App\Services\RequirementDocuments::officeOriginals($service['requirements'] ?? [], $service['requirement_rows'] ?? null);
                    $applicationUpdate = [
                        'requirement_file_path' => count($storedFiles) === 1 ? $storedFiles[0] : json_encode($storedFiles),
                        'requirement_file_name' => count($storedNames) === 1 ? $storedNames[0] : json_encode($storedNames),
                        'updated_at' => now(),
                    ];
                    if (SeniorIncentives::isIncentive($slug) && \App\Services\IncentiveBatches::ready()) {
                        $applicationUpdate['application_batch_id'] = \App\Services\IncentiveBatches::openFor(SeniorIncentives::programOf($slug))?->id;
                    }
                    // What the upload check could not confirm, for the admin who checks the files.
                    if ($documentFlags && \App\Services\DocumentFlags::ready()) {
                        $applicationUpdate['document_flags'] = json_encode($documentFlags);
                    }
                    if ($officeOriginals && \Illuminate\Support\Facades\Schema::hasColumn('service_applications', 'original_documents')) {
                        $applicationUpdate['original_documents'] = json_encode(array_map(
                            fn ($label) => ['label' => $label, 'received_at' => null, 'received_by' => null],
                            $officeOriginals
                        ));
                        $applicationUpdate['originals_pending'] = count($officeOriginals);
                    }
                    DB::table('service_applications')->where('id', $applicationId)->update($applicationUpdate);
                    // Due date from the service's processing time (if the Head set one).
                    \App\Services\ApplicationDeadlines::stamp((int) $applicationId);

                    DB::table('service_application_status_logs')->insert([
                        'application_id' => $applicationId,
                        'from_step_status' => null,
                        'to_step_status' => 'Pending',
                        'changed_by' => $senior_id,
                        'note' => 'Application submitted by senior',
                        'created_at' => now(),
                    ]);
                    \App\Services\ApplicationRouting::audit((int) $applicationId, null, 'Pending');

                    $senior = DB::table('seniors')->where('id', $senior_id)->first();
                    // Incentives are checked by the OSCA Head; OSCA Office services by the Encoder;
                    // the other services by the Federation President.
                    $isIncentive = SeniorIncentives::isIncentive($slug);
                    $isOscaOffice = \App\Services\ApplicationRouting::isOscaOffice($slug);
                    Notification::notifyAdminsForRole(
                        $isIncentive ? 'head_admin' : ($isOscaOffice ? 'encoder' : 'federation_president'),
                        'new_application',
                        $isIncentive ? 'New incentive application' : ($isOscaOffice ? 'New OSCA Office service application' : 'Bagong Aplikasyon sa Serbisyo'),
                        ($senior ? "{$senior->last_name}, {$senior->first_name}" : 'Isang senior')
                            . " ay nag-apply para sa \"{$service['title']}\".",
                        $isIncentive
                            ? route('admin.reports.incentives', ['status' => 'pending'])
                            : ($isOscaOffice
                                ? route('admin.encoder.service_applications.service', ['service' => $slug, 'step' => 'Pending'])
                                : route('admin.federation.service_applications.index'))
                    );
                    // Requirements the OSCA Head marked "original": the senior brings the paper to the office.
                    $originals = array_values(array_unique(array_merge(
                        \App\Services\ServiceCatalog::originalsOf($service['requirement_rows'] ?? []),
                        $officeOriginals
                    )));
                    $bringOriginals = $originals ? ' ' . \App\Services\EmailTemplates::text('service_steps', 'msg_originals', ['documents' => implode(', ', $originals)]) : '';
                    $this->sendServiceApplicationEmail(
                        $senior,
                        $service['title'],
                        $service['office'],
                        $service['requirements'] ?? [],
                        'Pending',
                        \App\Services\EmailTemplates::text('service_steps', $isIncentive ? 'msg_submitted_incentive' : ($isOscaOffice ? 'msg_submitted_osca' : 'msg_submitted')) . $bringOriginals
                    );
                    $trackingNo = \App\Services\ApplicationTracking::number((object) ['id' => $applicationId, 'applied_at' => now()]);
                    $message = "Matagumpay na naipadala ang iyong aplikasyon! Ang iyong tracking number: {$trackingNo}. Pumunta sa tanggapan ({$service['office']}) dala ang mga kinakailangang requirements." . $bringOriginals;
                    $message_type = "success";
                }
            }
        }

        $serviceApplications = DB::table('service_applications')
            ->where('senior_id', $senior_id)
            ->orderByDesc('applied_at')
            ->get();

        $applicationHistory = DB::table('service_application_status_logs')
            ->join('service_applications', 'service_application_status_logs.application_id', '=', 'service_applications.id')
            ->where('service_applications.senior_id', $senior_id)
            ->select('service_application_status_logs.*', 'service_applications.service_name', 'service_applications.applied_at')
            ->orderByDesc('service_application_status_logs.created_at')
            ->get();

        $applicationStats = [
            'total' => $serviceApplications->count(),
            'active' => $serviceApplications->whereNotIn('step_status', ['Claimed', 'Rejected'])->count(),
            'claimed' => $serviceApplications->where('step_status', 'Claimed')->count(),
        ];

        // Read again: what was just sent can no longer be applied for.
        $catalog = array_filter($this->seniorServiceCatalog($senior), fn ($service) => empty($service['program']) !== $incentivesPage);
        $documentLibrary = \App\Services\RequirementDocuments::library((int) $senior_id);
        // Read once; each Apply form checks its requirements against it.
        $documentItems = \App\Services\RequirementDocuments::libraryItems((int) $senior_id);

        // My Applications are on this page too.
        $applications = $this->seniorApplications((int) $senior_id, $catalog);

        if ($incentivesPage) {
            $pensionEntries = \App\Services\SeniorPensionHistory::for((int) $senior_id);
            $applications = $applications->filter(fn ($app) => SeniorIncentives::isIncentive($app->service_slug))->values();

            return view('senior.incentives', [
                'catalog' => $catalog, 'message' => $message, 'message_type' => $message_type,
                'documentItems' => $documentItems, 'senior' => $senior,
                'cards' => SeniorIncentives::cardsFor($senior),
                'applications' => $applications,
                'applicationHistory' => $applicationHistory->whereIn('application_id', $applications->pluck('id')->all())->values(),
                'pensionEntries' => $pensionEntries,
                'pensionSummary' => \App\Services\SeniorPensionHistory::summary($pensionEntries),
            ]);
        }

        return view('senior.services', compact(
            'catalog', 'message', 'message_type', 'serviceApplications', 'applicationHistory', 'applicationStats', 'documentLibrary', 'documentItems', 'senior', 'applications'
        ));
    }

    private function sendServiceApplicationEmail($senior, string $serviceName, string $office, array $requirements, string $status, string $message): void
    {
        \App\Services\SmsService::toSenior($senior, 'service_update', ['service' => $serviceName, 'status' => $status, 'message' => $message]);
        if (empty($senior->email)) {
            return;
        }

        try {
            Mail::to($senior->email)->send(new ServiceApplicationUpdateMail(
                $senior->first_name,
                $serviceName,
                $office,
                $requirements,
                $status,
                $message
            ));
        } catch (\Throwable $e) {
            Log::warning('Hindi naipadala ang service application email sa senior #' . $senior->id . ': ' . $e->getMessage());
        }
    }

    /** My Applications is now part of Services: one page to apply and to follow each application. */
    public function myApplications()
    {
        if (!session('senior_id')) return redirect()->route('senior.login.form');

        return redirect()->to(route('senior.services') . '#my-applications');
    }

    /** The senior's applications with their requirements, office and payout schedule, newest first. */
    private function seniorApplications(int $senior_id, array $catalog)
    {
        $applications = DB::table('service_applications')
            ->where('senior_id', $senior_id)
            ->orderByDesc('applied_at')
            ->get()
            ->map(function ($app) use ($catalog) {
                $serviceId = $app->service_id ?? null;
                $serviceSlug = $app->service_slug;

                if (empty($serviceSlug) && $serviceId) {
                    $service = DB::table('services')->where('id', $serviceId)->first();
                    $serviceSlug = $service ? Str::slug($service->title) : null;
                }

                $match = $serviceSlug && isset($catalog[$serviceSlug]) ? $catalog[$serviceSlug] : SeniorIncentives::service($serviceSlug);
                $app->requirements = $match['requirements'] ?? [];
                $app->requirement_rows = $match['requirement_rows'] ?? null;
                $app->office = $match['office'] ?? null;
                $app->service_title = $match['title'] ?? ($app->service_name ?? 'Service');
                $app->service_slug = $serviceSlug;
                $app->progress = \App\Services\SeniorApplicationProgress::for($app, $app->requirements, $app->requirement_rows);
                return $app;
            });

        // The payout date and place of scheduled incentives.
        $batchIds = $applications->pluck('payout_batch_id')->filter()->unique();
        $batches = $batchIds->isEmpty() || !\Illuminate\Support\Facades\Schema::hasTable('incentive_payout_batches') ? collect() : DB::table('incentive_payout_batches')->whereIn('id', $batchIds)->get()->keyBy('id');
        $applications->each(function ($app) use ($batches) {
            $app->payout = $batches[$app->payout_batch_id ?? 0] ?? null;
        });

        return $applications;
    }

    // Quarterly Health Update
    public function healthUpdateForm()
    {
        $senior_id = session('senior_id');
        if (!$senior_id) return redirect()->route('senior.login.form');

        $senior = DB::table('seniors')->where('id', $senior_id)->first();
        $assistanceRecords = DB::table('senior_assistances')
            ->where('senior_id', $senior_id)
            ->orderBy('assistance_type')
            ->get();

        $quarter = SeniorHealthUpdate::currentQuarter();
        $year = now()->year;

        $alreadySubmitted = SeniorHealthUpdate::where('senior_id', $senior_id)
            ->where('quarter', $quarter)
            ->where('year', $year)
            ->exists();

            $history = SeniorHealthUpdate::where('senior_id', $senior_id)
            ->with('illnessSnapshots')
            ->orderByDesc('year')
            ->orderByDesc('quarter')
            ->get();
        // Mga sakit na naitala noong registration — ito rin ang i-uupdate
        // dito bawat quarter, hindi na gagawa ng bagong listahan.
        $illnessChoices = SeniorIllness::choicesFor(SeniorIllness::where('senior_id', $senior_id)->get());

        // The form is open once each quarter; after sending it, it opens again on the first day of the next quarter.
        $closes = now()->lastOfQuarter();
        $nextOpens = now()->firstOfQuarter()->addMonthsNoOverflow(3);
        $myIllnesses = SeniorIllness::where('senior_id', $senior_id)->orderBy('illness_name')->get();

        return view('senior.health_update', compact(
            'senior', 'quarter', 'year', 'alreadySubmitted', 'history', 'illnessChoices', 'assistanceRecords',
            'closes', 'nextOpens', 'myIllnesses'
        ));
        }

    public function healthUpdateSubmit(Request $request)
    {
        $senior_id = session('senior_id');
        if (!$senior_id) return redirect()->route('senior.login.form');

        $quarter = SeniorHealthUpdate::currentQuarter();
        $year = now()->year;

        // The form asks feet and inches (5 ft 2 in); the record keeps inches (62).
        if ($request->hasAny(['height_ft', 'height_inch'])) {
            $request->validate([
                'height_ft' => 'nullable|required_with:height_inch|integer|min:3|max:8',
                'height_inch' => 'nullable|numeric|min:0|max:11.9',
            ], [
                'height_ft.required_with' => 'Ilagay ang taas sa feet (ft).',
                'height_ft.min' => 'Ang taas ay dapat 3 hanggang 8 feet.',
                'height_ft.max' => 'Ang taas ay dapat 3 hanggang 8 feet.',
                'height_inch.max' => 'Ang inches ay dapat 0 hanggang 11.',
            ]);
            $request->merge(['height_in' => filled($request->input('height_ft'))
                ? (int) $request->input('height_ft') * 12 + (float) ($request->input('height_inch') ?: 0)
                : null]);
        }

        try {
            $request->validate([
                'weight_kg'          => 'nullable|numeric|min:1|max:400',
                'height_in'          => 'nullable|numeric|min:1|max:120',
                'notes'              => 'nullable|string|max:1000',
                'medication' => 'nullable|string|max:2000',
                'other_health_concerns' => 'nullable|string|max:2000',
                'assistance_received' => 'nullable|string|max:3000',
                'assistance_needed' => 'nullable|string|max:3000',
                'illnesses'          => 'nullable|array',
                'new_illness.name'   => 'nullable|string|max:50',
            ]);

            app(SeniorHealthUpdateService::class)->submit($senior_id, [
                'weight_kg' => $request->weight_kg,
                'height_in' => $request->height_in,
                'notes' => $request->notes,
                'medication' => $request->medication,
                'other_health_concerns' => $request->other_health_concerns,
                'assistance_received' => $this->splitAssistanceLines($request->input('assistance_received')),
                'assistance_needed' => $this->splitAssistanceLines($request->input('assistance_needed')),
                'recorded_by_type' => 'senior',
                'recorded_by_id' => $senior_id,
                'illnesses' => $request->input('illnesses', []),
                'new_illness' => $request->input('new_illness', []),
            ]);

            app(AuditLogService::class)->log(
                'health_update_submitted',
                'senior',
                $senior_id,
                null,
                'Senior submitted quarterly health update.'
            );

            return redirect()->route('senior.health_update')
                ->with('status', 'Salamat! Naitala na ang iyong quarterly health update para sa Q'.$quarter.' '.$year.'.');
        } catch (\RuntimeException $e) {
            return redirect()->route('senior.health_update')
                ->with('status', $e->getMessage());
        }
    }

    /** The senior changes "being treated / not yet" of an illness anytime, not only in the quarterly update. */
    public function updateIllnessTreatment(Request $request)
    {
        $senior_id = session('senior_id');
        if (!$senior_id) return redirect()->route('senior.login.form');

        $request->validate([
            'treatment' => 'required|array',
            'treatment.*' => 'required|in:Oo,Hindi',
        ]);

        $changed = [];
        $illnesses = SeniorIllness::where('senior_id', $senior_id)->whereIn('id', array_keys($request->input('treatment')))->get();
        foreach ($illnesses as $illness) {
            $status = $request->input('treatment.' . $illness->id);
            if ($illness->treatment_status !== $status) {
                $illness->treatment_status = $status;
                $illness->save();
                $changed[] = $illness->illness_name . ': ' . ($status === 'Oo' ? 'treated' : 'not yet treated');
            }
        }

        if ($changed) {
            app(AuditLogService::class)->log('illness_treatment_updated', 'senior', $senior_id, null,
                'Senior updated the treatment of: ' . implode('; ', $changed) . '.');
        }

        return redirect()->route('senior.health_update')
            ->with('status', $changed ? __('Saved. Your illness list is updated.') : __('Nothing was changed.'));
    }

    private function splitAssistanceLines(?string $value): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\n|\r/', (string) $value) ?: []),
            fn ($line) => $line !== ''
        ));
    }

    // About OSCA
    public function about_osca()
    {
        $officeMembers = \App\Services\OscaDirectory::officeMembers();
        $barangayMembers = \App\Services\OscaDirectory::barangayPresidents();

        return view('senior.about_osca', compact('officeMembers', 'barangayMembers'));
    }

    // Application / Registration Status History
    /** My Pension is now the second tab of Financial Incentives. */
    public function myPension()
    {
        if (!session('senior_id')) return redirect()->route('senior.login.form');

        return redirect()->to(route('senior.incentives') . '#pension');
    }

    public function statusHistory()
    {
        $senior_id = session('senior_id');
        if (!$senior_id) return redirect()->route('senior.login.form');

        $senior = DB::table('seniors')->where('id',$senior_id)->first();

        $logs = DB::table('senior_status_logs')
            ->where('senior_id', $senior_id)
            ->orderByDesc('created_at')
            ->get();

        return view('senior.status_history', compact('senior','logs'));
    }
    // Notifications (bell icon)
    public function notifications()
    {
        $senior_id = session('senior_id');
        if (!$senior_id) return redirect()->route('senior.login.form');

        $notifications = Notification::where('recipient_type', 'senior')
            ->where('recipient_id', $senior_id)
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();

        return response()->json([
            'unread' => $notifications->where('is_read', false)->count(),
            'items'  => $notifications,
        ]);
    }

    public function markNotificationsRead()
    {
        $senior_id = session('senior_id');
        if (!$senior_id) return redirect()->route('senior.login.form');

        Notification::where('recipient_type', 'senior')
            ->where('recipient_id', $senior_id)
            ->update(['is_read' => true]);

        if (request()->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('status', 'Marked all notifications as read.');
    }
    // Logout
    public function logout(Request $request)
    {
        $request->session()->flush();
        return redirect()->route('senior.login.form')->with('status','Successfully logged out.');
    }
}
