<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesAdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Senior;
use App\Models\SeniorDocument;
use App\Models\SeniorStatusLog;
use App\Models\ActivitySummary;
use App\Services\AuditLogService;
use App\Services\AllowanceBudgetAllocator;
use App\Services\BeneficiaryPrioritizationService;
use App\Services\EmailTemplates;
use App\Services\SeniorHealthFlags;
use App\Services\SeniorIncentives;
use App\Services\SocialPensionRosterService;
use App\Services\SeniorEmailNotificationService;
use App\Mail\SeniorStatusChangedMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use App\Models\Conversation;
use App\Models\ChatMessage;

class AdminPortalController extends Controller
{
    private const SENIOR_LIST_MAIN_STATUSES = ['Pending', 'Interview', 'Approved', 'Rejected'];

    /**
     * Service applications are grouped into three outcomes for banners,
     * filters, and reports: anything not yet claimed or rejected is pending.
     */
    private const SERVICE_OUTCOMES = ['pending', 'completed', 'rejected'];

    private function applyServiceOutcomeFilter($query, ?string $outcome): void
    {
        $column = 'service_applications.step_status';

        match ($outcome) {
            'completed' => $query->where($column, 'Claimed'),
            'rejected' => $query->where($column, 'Rejected'),
            'pending' => $query->where(function ($q) use ($column) {
                $q->whereNull($column)->orWhereNotIn($column, ['Claimed', 'Rejected']);
            }),
            default => null,
        };
    }

    private function serviceOutcomeCounts(): array
    {
        $byStage = DB::table('service_applications')
            ->select('step_status', DB::raw('COUNT(*) as total'))
            ->groupBy('step_status')
            ->pluck('total', 'step_status');

        $total = (int) $byStage->sum();
        $completed = (int) ($byStage['Claimed'] ?? 0);
        $rejected = (int) ($byStage['Rejected'] ?? 0);

        return [
            'total' => $total,
            'pending' => $total - $completed - $rejected,
            'completed' => $completed,
            'rejected' => $rejected,
        ];
    }

    use ManagesAdminAccess;

    // =========================================================
    // ADMIN CHAT / MESSAGES
    // =========================================================

    public function chatCompose()
    {
        $role = $this->currentAdminRole();
        $barangayId = $role === 'barangay_admin' ? $this->currentBarangayId() : null;
        $currentSource = session('account_source', 'admins');
        $currentId = $this->currentAdminId();

        $seniors = DB::table('seniors')
            ->where('status', 'Approved')
            ->where('active', 1)
            ->where('is_deceased', 0)
            ->when($role === 'federation_president', fn ($query) => $query->whereRaw('1 = 0'))
            ->when($barangayId, fn ($query) => $query->where('barangay_id', $barangayId))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name']);

        $adminRecipients = DB::table('admins')
            ->where('active', 1)
            ->when($role === 'federation_president', fn ($query) => $query->whereRaw('1 = 0'))
            ->where('id', '!=', $currentSource === 'admins' ? $currentId : 0)
            ->get(['id', 'username', 'full_name', 'role'])
            ->map(fn ($account) => [
                'value' => 'admin:admins:' . $account->id,
                'name' => $account->full_name ?: $account->username,
                'role' => $this->chatRoleLabel($account->role),
            ]);

        $barangayRecipients = DB::table('barangay_admin_accounts')
            ->where('status', 'Active')
            ->whereNull('archived_at')
            ->where('id', '!=', $currentSource === 'barangay_admin' ? $currentId : 0)
            ->get(['id', 'username', 'brgy_staff_name', 'role'])
            ->map(fn ($account) => [
                'value' => 'admin:barangay_admin:' . $account->id,
                'name' => $account->brgy_staff_name ?: $account->username,
                'role' => $this->chatRoleLabel($account->role),
            ]);
        $adminRecipients = $adminRecipients->concat($barangayRecipients)->sortBy('name')->values();

        return view('admin.chat.compose', compact('seniors', 'adminRecipients', 'role'));
    }

    public function chatComposeStore(Request $request)
    {
        $validated = $request->validate([
            'recipient' => ['required', 'string', 'regex:/^(senior:\\d+|admin:(admins|barangay_admin):\\d+)$/'],
            'body' => 'required|string|max:2000',
        ]);

        $role = $this->currentAdminRole();
        $senderId = $this->currentAdminId();
        $senderSource = session('account_source', 'admins');
        [$recipientType, $recipientSource, $recipientId] = array_pad(explode(':', $validated['recipient']), 3, null);

        abort_if(!$senderId, 401);

        if ($recipientType === 'senior') {
            abort_if($role === 'federation_president', 403, 'Federation messaging is limited to Barangay and OSCA admin coordination.');
            $barangayId = $role === 'barangay_admin' ? $this->currentBarangayId() : null;
            $senior = DB::table('seniors')
                ->where('id', (int) $recipientSource)
                ->where('status', 'Approved')
                ->where('active', 1)
                ->where('is_deceased', 0)
                ->when($barangayId, fn ($query) => $query->where('barangay_id', $barangayId))
                ->first();

            abort_if(!$senior, 403, 'You cannot message this senior.');

            $conversation = Conversation::firstOrCreate(
                ['senior_id' => $senior->id, 'recipient_role' => $role, 'conversation_type' => 'senior'],
                ['last_message_at' => now()]
            );

            $conversation->messages()->create([
                'sender_type' => 'admin',
                'sender_id' => $senderId,
                'sender_source' => $senderSource,
                'body' => $validated['body'],
                'is_read' => true,
                'created_at' => now(),
            ]);
        } else {
            abort_if(
                $role === 'federation_president' && $recipientSource !== 'barangay_admin',
                403,
                'Federation messaging is limited to Barangay Admins.'
            );
            $recipientTable = $recipientSource === 'barangay_admin' ? 'barangay_admin_accounts' : 'admins';
            $recipient = DB::table($recipientTable)
                ->where('id', (int) $recipientId)
                ->when($recipientSource === 'barangay_admin', fn ($query) => $query->where('status', 'Active')->whereNull('archived_at'))
                ->when($recipientSource === 'admins', fn ($query) => $query->where('active', 1))
                ->first();

            abort_if(!$recipient, 404, 'The selected admin account was not found or is inactive.');
            abort_if($senderSource === $recipientSource && (int) $senderId === (int) $recipientId, 422, 'You cannot send a message to your own account.');

            $conversation = Conversation::query()
                ->where('conversation_type', 'admin')
                ->where(function ($query) use ($senderId, $senderSource, $recipientId, $recipientSource) {
                    $query->where(function ($pair) use ($senderId, $senderSource, $recipientId, $recipientSource) {
                        $pair->where('admin_sender_id', $senderId)
                            ->where('admin_sender_source', $senderSource)
                            ->where('admin_recipient_id', $recipientId)
                            ->where('admin_recipient_source', $recipientSource);
                    })->orWhere(function ($pair) use ($senderId, $senderSource, $recipientId, $recipientSource) {
                        $pair->where('admin_sender_id', $recipientId)
                            ->where('admin_sender_source', $recipientSource)
                            ->where('admin_recipient_id', $senderId)
                            ->where('admin_recipient_source', $senderSource);
                    });
                })
                ->first();

            if (!$conversation) {
                $conversation = Conversation::create([
                    'conversation_type' => 'admin',
                    'senior_id' => null,
                    'recipient_role' => null,
                    'admin_sender_id' => $senderId,
                    'admin_sender_source' => $senderSource,
                    'admin_recipient_id' => (int) $recipientId,
                    'admin_recipient_source' => $recipientSource,
                    'last_message_at' => now(),
                ]);
            }

            $conversation->messages()->create([
                'sender_type' => 'admin',
                'sender_id' => $senderId,
                'sender_source' => $senderSource,
                'body' => $validated['body'],
                'is_read' => false,
                'created_at' => now(),
            ]);
        }

        $conversation->update(['last_message_at' => now()]);

        return redirect()->route('admin.chat.show', ['id' => $conversation->id, 'embed' => $request->boolean('embed') ? 1 : null])
            ->with('success', 'Message sent.');
    }

    /**
     * Display conversations addressed to the current admin role.
     */
    public function chatInbox()
    {
        $role = $this->currentAdminRole();
        $adminId = $this->currentAdminId();
        $adminSource = session('account_source', 'admins');
        $query = Conversation::with([
                'senior.barangay',
                'latestMessage'
            ])
            ->where(function ($query) use ($role, $adminId, $adminSource) {
                $query->where(function ($seniorQuery) use ($role) {
                    $seniorQuery->where('conversation_type', 'senior')
                        ->where('recipient_role', $role);
                    if ($role === 'barangay_admin') {
                        $barangayId = $this->currentBarangayId();
                        if ($barangayId) {
                            $seniorQuery->whereHas('senior', fn ($q) => $q->where('barangay_id', $barangayId));
                        }
                    }
                })->orWhere(function ($adminQuery) use ($adminId, $adminSource) {
                    $adminQuery->where('conversation_type', 'admin')
                        ->where(function ($participants) use ($adminId, $adminSource) {
                            $participants->where(function ($sender) use ($adminId, $adminSource) {
                                $sender->where('admin_sender_id', $adminId)->where('admin_sender_source', $adminSource);
                            })->orWhere(function ($recipient) use ($adminId, $adminSource) {
                                $recipient->where('admin_recipient_id', $adminId)->where('admin_recipient_source', $adminSource);
                            });
                        });
                });
            })
            ->orderByDesc('last_message_at');

        $conversations = $query->paginate(20);

        $conversations->getCollection()->each(function ($conversation) use ($adminId, $adminSource) {
            $conversation->is_admin_conversation = $conversation->conversation_type === 'admin';
            if ($conversation->is_admin_conversation) {
                $isSender = (int) $conversation->admin_sender_id === (int) $adminId
                    && $conversation->admin_sender_source === $adminSource;
                $source = $isSender ? $conversation->admin_recipient_source : $conversation->admin_sender_source;
                $id = $isSender ? $conversation->admin_recipient_id : $conversation->admin_sender_id;
                $otherAdmin = $this->findAdminChatAccount($source, (int) $id);
                $conversation->display_name = $otherAdmin['name'] ?? 'Admin';
                $conversation->display_context = $otherAdmin['role'] ?? 'Admin';
            } else {
                $conversation->display_name = trim((optional($conversation->senior)->last_name ?? '') . ', ' . (optional($conversation->senior)->first_name ?? ''));
                $conversation->display_context = 'Senior';
            }
        });

        $view = $role === 'barangay_admin' ? 'admin.chat.inbox_barangay' : 'admin.chat.inbox';

        return view($view, compact('conversations'));
    }

    /**
     * Open one conversation and display its messages.
     */
    public function chatShow($id)
    {
        $conversation = $this->authorizedChatConversation($id);
        $role = $this->currentAdminRole();

        if ($conversation->conversation_type === 'admin') {
            $isSender = (int) $conversation->admin_sender_id === (int) $this->currentAdminId()
                && $conversation->admin_sender_source === session('account_source', 'admins');
            $otherSource = $isSender ? $conversation->admin_recipient_source : $conversation->admin_sender_source;
            $otherId = $isSender ? $conversation->admin_recipient_id : $conversation->admin_sender_id;
            $otherAdmin = $this->findAdminChatAccount($otherSource, (int) $otherId);
            $conversationTitle = $otherAdmin['name'] ?? 'Admin';
            $conversationSubtitle = $otherAdmin['role'] ?? 'Admin';
        } else {
            $conversationTitle = trim((optional($conversation->senior)->last_name ?? '') . ', ' . (optional($conversation->senior)->first_name ?? ''));
            $conversationSubtitle = 'Senior';
        }

        $view = $role === 'barangay_admin' ? 'admin.chat.show_barangay' : 'admin.chat.show';

        return view($view, compact('conversation', 'conversationTitle', 'conversationSubtitle'));
    }

    public function markChatMessagesRead(Request $request, $id)
    {
        $conversation = $this->authorizedChatConversation($id);

        $unread = ChatMessage::where('conversation_id', $conversation->id)
            ->where('is_read', 0);
        if ($conversation->conversation_type === 'admin') {
            $unread->where('sender_type', 'admin')
                ->where(function ($query) {
                    $query->where('sender_id', '!=', $this->currentAdminId())
                        ->orWhere('sender_source', '!=', session('account_source', 'admins'));
                });
        } else {
            $unread->where('sender_type', 'senior');
        }
        $unread->update(['is_read' => 1]);

        $parameters = ['id' => $id, 'read_receipt' => 1];
        if ($request->boolean('embed') || $request->input('embed') == '1') {
            $parameters['embed'] = 1;
        }

        return redirect()->route('admin.chat.show', $parameters);
    }

    private function authorizedChatConversation($id): Conversation
    {
        $role = $this->currentAdminRole();
        $conversation = Conversation::with(['senior', 'messages'])->findOrFail($id);

        if ($conversation->conversation_type === 'admin') {
            abort_unless($this->isAdminConversationParticipant($conversation), 403, 'You do not have access to this conversation.');
        } else {
            abort_if($conversation->recipient_role !== $role, 403, 'You do not have access to this conversation.');
            if ($role === 'barangay_admin') {
                $this->ensureBarangayAccessForSenior((int) optional($conversation->senior)->barangay_id);
            }
        }

        return $conversation;
    }

    /**
     * Send an admin reply to a conversation.
     */
    public function chatReply(Request $request, $id)
    {
        $request->validate([
            'body' => 'required|string|max:5000'
        ]);

        $role = $this->currentAdminRole();
        $adminId = $this->currentAdminId();

        $conversation = Conversation::findOrFail($id);

        if ($conversation->conversation_type === 'admin') {
            abort_unless($this->isAdminConversationParticipant($conversation), 403);
        } else {
            abort_if($conversation->recipient_role !== $role, 403);
            if ($role === 'barangay_admin') {
                $seniorBrgy = DB::table('seniors')
                    ->where('id', $conversation->senior_id)
                    ->value('barangay_id');

                $this->ensureBarangayAccessForSenior((int) $seniorBrgy);
            }
        }

        ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type'     => 'admin',
            'sender_id'       => $adminId,
            'sender_source'   => session('account_source', 'admins'),
            'body'            => $request->body,
            'is_read'         => 0,
            'created_at'      => now(),
        ]);

        $conversation->update([
            'last_message_at' => now()
        ]);

        if ($request->boolean('embed') || $request->input('embed') == '1') {
            return redirect()
                ->route('admin.chat.show', ['id' => $id, 'embed' => 1])
                ->with('success', 'Message sent.');
        }

        return back()->with('success', 'Message sent.');
    }

    private function isAdminConversationParticipant(Conversation $conversation): bool
    {
        $adminId = (int) $this->currentAdminId();
        $source = session('account_source', 'admins');

        return (
            (int) $conversation->admin_sender_id === $adminId
            && $conversation->admin_sender_source === $source
        ) || (
            (int) $conversation->admin_recipient_id === $adminId
            && $conversation->admin_recipient_source === $source
        );
    }

    private function findAdminChatAccount(?string $source, int $id): ?array
    {
        if ($id < 1 || !in_array($source, ['admins', 'barangay_admin'], true)) {
            return null;
        }

        $account = $source === 'barangay_admin'
            ? DB::table('barangay_admin_accounts')->where('id', $id)->first()
            : DB::table('admins')->where('id', $id)->first();

        if (!$account) {
            return null;
        }

        $name = $source === 'barangay_admin'
            ? ($account->brgy_staff_name ?? $account->username ?? 'Admin')
            : ($account->full_name ?? $account->username ?? 'Admin');

        return [
            'name' => $name,
            'role' => $this->chatRoleLabel($account->role ?? ''),
        ];
    }

    private function chatRoleLabel(string $role): string
    {
        return [
            'head_admin' => 'Head Admin',
            'encoder' => 'Encoder',
            'staff' => 'Staff',
            'barangay_admin' => 'Barangay Admin',
            'system_admin' => 'System Admin',
            'mswdo_president' => 'MSWDO President',
            'federation_president' => 'Federation President',
        ][$role] ?? 'Admin';
    }

    // =========================================================
    // FLOATING CHAT API (JSON)
    // =========================================================

    private function currentChatBarangayId(bool $lockForUpdate = false): ?int
    {
        if (session('role') !== 'barangay_admin') {
            return null;
        }

        $query = DB::table('barangay_admin_accounts')
            ->where('id', session('admin_id'))
            ->where('role', 'barangay_admin')
            ->where('status', 'Active')
            ->whereNull('archived_at');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $barangayId = $query->value('barangay_id');

        return $barangayId ? (int) $barangayId : null;
    }

    private function chatApiForbidden()
    {
        return response()->json(['error' => 'Forbidden'], 403);
    }

    private function chatApiNotFound()
    {
        return response()->json(['error' => 'Not found'], 404);
    }

    public function chatApiList()
    {
        try {
            $role = session('role');
            $barangayId = $this->currentChatBarangayId();
            if ($role === 'barangay_admin' && $barangayId === null) {
                return $this->chatApiForbidden();
            }

            $query = DB::table('conversations')
                ->join('seniors', 'conversations.senior_id', '=', 'seniors.id')
                ->select(
                    'conversations.id',
                    'conversations.last_message_at',
                    'seniors.first_name',
                    'seniors.last_name'
                )
                ->orderByDesc('conversations.last_message_at')
                ->limit(30);

            if ($role === 'barangay_admin') {
                $query->where('conversations.recipient_role', 'barangay_admin')
                    ->where('seniors.barangay_id', $barangayId);
            } else {
                // head_admin, encoder, staff — their role threads
                $query->where('conversations.recipient_role', $role);
            }

            $rows = $query->get();
            $list = [];
            $totalUnread = 0;

            foreach ($rows as $c) {
                $last = DB::table('chat_messages')
                    ->where('conversation_id', $c->id)
                    ->orderByDesc('id')
                    ->first();

                $unread = (int) DB::table('chat_messages')
                    ->where('conversation_id', $c->id)
                    ->where('sender_type', 'senior')
                    ->where('is_read', 0)
                    ->count();

                $totalUnread += $unread;

                $list[] = [
                    'id' => $c->id,
                    'senior_name' => trim(($c->last_name ?? '') . ', ' . ($c->first_name ?? '')),
                    'preview' => \Illuminate\Support\Str::limit($last->body ?? '—', 60),
                    'time' => $c->last_message_at
                        ? \Carbon\Carbon::parse($c->last_message_at)->diffForHumans()
                        : '',
                    'unread' => $unread,
                ];
            }

            return response()->json([
                'conversations' => $list,
                'total_unread' => $totalUnread,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'conversations' => [],
                'error' => 'Unable to load conversations.',
            ], 500);
        }
    }

    public function chatApiShow($id)
    {
        try {
            $role = session('role');
            $barangayId = $this->currentChatBarangayId();
            if ($role === 'barangay_admin' && $barangayId === null) {
                return $this->chatApiForbidden();
            }

            $conversationQuery = DB::table('conversations')->where('conversations.id', $id);
            if ($role === 'barangay_admin') {
                $conversationQuery
                    ->where('conversations.recipient_role', 'barangay_admin')
                    ->whereExists(function ($query) use ($barangayId) {
                        $query->selectRaw('1')
                            ->from('seniors')
                            ->whereColumn('seniors.id', 'conversations.senior_id')
                            ->where('seniors.barangay_id', $barangayId);
                    });
            }

            $conversation = $conversationQuery->first();
            if (!$conversation) {
                return $this->chatApiNotFound();
            }

            if ($role !== 'barangay_admin' && $conversation->recipient_role !== $role) {
                return $this->chatApiForbidden();
            }

            $senior = DB::table('seniors')->where('id', $conversation->senior_id)->first();

            $msgs = DB::table('chat_messages')
                ->where('conversation_id', $id)
                ->orderBy('id')
                ->get()
                ->map(function ($m) {
                    return [
                        'id' => $m->id,
                        'mine' => $m->sender_type === 'admin',
                        'body' => $m->body,
                        'label' => $m->sender_type === 'admin' ? 'You' : 'Senior',
                        'time' => $m->created_at
                            ? \Carbon\Carbon::parse($m->created_at)->format('M d, g:i A')
                            : '',
                    ];
                });

            return response()->json([
                'id' => $conversation->id,
                'senior_name' => $senior
                    ? trim(($senior->last_name ?? '') . ', ' . ($senior->first_name ?? ''))
                    : 'Senior',
                'messages' => $msgs,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['error' => 'Unable to load conversation.'], 500);
        }
    }

    public function chatApiMarkRead($id)
    {
        try {
            $role = session('role');
            $adminId = session('admin_id');
            if (!$adminId) {
                return response()->json(['error' => 'Not logged in'], 401);
            }

            $result = DB::transaction(function () use ($role, $id) {
                $barangayId = $this->currentChatBarangayId(true);
                if ($role === 'barangay_admin' && $barangayId === null) {
                    return ['response' => $this->chatApiForbidden()];
                }

                $conversationQuery = DB::table('conversations')->where('conversations.id', $id);
                if ($role === 'barangay_admin') {
                    $conversationQuery
                        ->where('conversations.recipient_role', 'barangay_admin')
                        ->whereExists(function ($query) use ($barangayId) {
                            $query->selectRaw('1')
                                ->from('seniors')
                                ->whereColumn('seniors.id', 'conversations.senior_id')
                                ->where('seniors.barangay_id', $barangayId);
                        });
                }

                $conversation = $conversationQuery
                    ->lockForUpdate()
                    ->first(['conversations.id', 'conversations.recipient_role']);
                if (!$conversation) {
                    return ['response' => $this->chatApiNotFound()];
                }
                if ($role !== 'barangay_admin' && $conversation->recipient_role !== $role) {
                    return ['response' => $this->chatApiForbidden()];
                }

                $markedRead = DB::table('chat_messages')
                    ->where('conversation_id', $conversation->id)
                    ->where('sender_type', 'senior')
                    ->where('is_read', 0)
                    ->update(['is_read' => 1]);

                return ['marked_read' => $markedRead];
            });

            if (isset($result['response'])) {
                return $result['response'];
            }

            return response()->json(['ok' => true, 'marked_read' => $result['marked_read']]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['error' => 'Unable to mark messages as read.', 'ok' => false], 500);
        }
    }

    public function chatApiReply(Request $request, $id)
    {
        try {
            $request->validate(['body' => 'required|string|max:5000']);

            $role = session('role');
            $adminId = session('admin_id');
            if (!$adminId) {
                return response()->json(['error' => 'Not logged in'], 401);
            }

            $result = DB::transaction(function () use ($role, $adminId, $id, $request) {
                $barangayId = $this->currentChatBarangayId(true);
                if ($role === 'barangay_admin' && $barangayId === null) {
                    return ['response' => $this->chatApiForbidden()];
                }

                $conversationQuery = DB::table('conversations')
                    ->leftJoin('seniors', 'conversations.senior_id', '=', 'seniors.id')
                    ->where('conversations.id', $id);
                if ($role === 'barangay_admin') {
                    $conversationQuery
                        ->where('conversations.recipient_role', 'barangay_admin')
                        ->where('seniors.barangay_id', $barangayId);
                }

                $conversation = $conversationQuery
                    ->select('conversations.id', 'conversations.recipient_role')
                    ->lockForUpdate()
                    ->first();
                if (!$conversation) {
                    return ['response' => $this->chatApiNotFound()];
                }
                if ($role !== 'barangay_admin' && $conversation->recipient_role !== $role) {
                    return ['response' => $this->chatApiForbidden()];
                }

                $msgId = DB::table('chat_messages')->insertGetId([
                    'conversation_id' => $id,
                    'sender_type'     => 'admin',
                    'sender_id'       => $adminId,
                    'body'            => $request->input('body'),
                    'is_read'         => 0,
                    'created_at'      => now(),
                ]);

                DB::table('conversations')->where('id', $id)->update([
                    'last_message_at' => now(),
                    'updated_at'      => now(),
                ]);

                return ['message_id' => $msgId];
            });

            if (isset($result['response'])) {
                return $result['response'];
            }

            return response()->json([
                'ok' => true,
                'message' => [
                    'id' => $result['message_id'],
                    'mine' => true,
                    'body' => $request->input('body'),
                    'label' => 'You',
                    'time' => now()->format('M d, g:i A'),
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Invalid input.'], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['error' => 'Unable to send message.', 'ok' => false], 500);
        }
    }

    public function chatApiSeniors(Request $request)
    {
        try {
            $role = session('role');
            $barangayId = $this->currentChatBarangayId();
            if ($role === 'barangay_admin' && $barangayId === null) {
                return $this->chatApiForbidden();
            }
            $q = $request->input('q', '');

            $query = DB::table('seniors')
                ->where('active', 1)
                ->where('status', 'Approved')
                ->select('id', 'first_name', 'last_name')
                ->orderBy('last_name')
                ->limit(20);

            if ($role === 'barangay_admin') {
                $query->where('barangay_id', $barangayId);
            }

            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    $w->where('last_name', 'like', "%{$q}%")
                      ->orWhere('first_name', 'like', "%{$q}%");
                });
            }

            return response()->json([
                'seniors' => $query->get()->map(fn ($s) => [
                    'id' => $s->id,
                    'name' => $s->last_name . ', ' . $s->first_name,
                ]),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['seniors' => [], 'error' => 'Unable to load seniors.'], 500);
        }
    }

    public function chatApiStart(Request $request)
    {
        try {
            $role = session('role') ?: 'encoder';
            $barangayId = $this->currentChatBarangayId();
            if ($role === 'barangay_admin' && $barangayId === null) {
                return $this->chatApiForbidden();
            }

            $request->validate([
                'senior_id' => $role === 'barangay_admin'
                    ? 'required|integer|min:1'
                    : 'required|exists:seniors,id',
                'body'      => 'required|string|max:5000',
            ]);

            $adminId = session('admin_id');

            if (!$adminId) {
                return response()->json(['error' => 'Not logged in', 'ok' => false], 401);
            }

            $result = DB::transaction(function () use ($role, $adminId, $request) {
                $barangayId = $this->currentChatBarangayId(true);
                if ($role === 'barangay_admin' && $barangayId === null) {
                    return ['response' => $this->chatApiForbidden()];
                }

                $seniorQuery = DB::table('seniors')->where('id', $request->input('senior_id'));
                if ($role === 'barangay_admin') {
                    $seniorQuery->where('barangay_id', $barangayId);
                }
                $senior = $seniorQuery->lockForUpdate()->first(['id']);
                if (!$senior) {
                    return ['response' => $this->chatApiNotFound()];
                }

                $recipientRole = in_array($role, ['head_admin', 'encoder', 'staff', 'barangay_admin', 'federation_president'], true)
                    ? $role
                    : 'encoder';

                $existing = DB::table('conversations')
                    ->where('senior_id', $senior->id)
                    ->where('recipient_role', $recipientRole)
                    ->first();

                if ($existing) {
                    $conversationId = $existing->id;
                    DB::table('conversations')->where('id', $conversationId)->update([
                        'last_message_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $conversationId = DB::table('conversations')->insertGetId([
                        'senior_id' => $senior->id,
                        'recipient_role' => $recipientRole,
                        'last_message_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('chat_messages')->insert([
                    'conversation_id' => $conversationId,
                    'sender_type'     => 'admin',
                    'sender_id'       => $adminId,
                    'body'            => $request->input('body'),
                    'is_read'         => 0,
                    'created_at'      => now(),
                ]);

                return ['conversation_id' => $conversationId];
            });

            if (isset($result['response'])) {
                return $result['response'];
            }

            return response()->json(['ok' => true, 'conversation_id' => $result['conversation_id']]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['ok' => false, 'error' => 'Invalid input.'], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'error' => 'Unable to send message.'], 500);
        }
    }

    // =========================================================
    // HEAD DASHBOARD
    // =========================================================
    // HEAD DASHBOARD

    // =========================================================

    public function headDashboard()
    {
        $dashboardSummary = app(\App\Services\SeniorDashboardSummary::class)->build(
            includeHealthAlerts: true
        );
        $recentRegistrationActivities = DB::table('senior_status_logs')
            ->join('seniors', 'senior_status_logs.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->whereIn('senior_status_logs.new_status', ['Approved', 'Rejected'])
            ->select(
                'senior_status_logs.new_status',
                'senior_status_logs.reason',
                'senior_status_logs.created_at',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.last_name',
                'barangays.name as barangay_name'
            )
            ->orderByDesc('senior_status_logs.created_at')
            ->limit(10)
            ->get();

        return view('admin.head.dashboard', compact('dashboardSummary', 'recentRegistrationActivities'));
    }
    // SENIORS
    // =========================================================

    public function beneficiaryRanking(Request $request)
    {
        $programs = config('decision_support.programs');
        $requestedProgram = $request->input('program_key', 'general');
        $programKey = isset($programs[$requestedProgram]) ? $requestedProgram : 'general';
        $prioritization = app(BeneficiaryPrioritizationService::class);
        $activeRuleset = $prioritization->activeRuleset($programKey);
        $assessmentStatus = $request->input('assessment_status', 'all');
        if (!in_array($assessmentStatus, ['all', 'assessed', 'incomplete', 'outdated', 'not_assessed'], true)) {
            $assessmentStatus = 'all';
        }

        $query = DB::table('seniors')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('seniors.status', 'Approved')
            ->where('seniors.active', 1)
            ->where('seniors.is_deceased', 0)
            ->select(
                'seniors.id as senior_id',
                'seniors.osca_id_no',
                'seniors.last_name',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.age',
                'seniors.birthdate',
                'seniors.ip_status',
                'seniors.status as senior_status',
                'seniors.barangay_id',
                'barangays.name as barangay_name'
            );

        if (Schema::hasColumn('seniors', 'ip_verified_at')) {
            $query->addSelect('seniors.ip_verified_at');
        }

        if ($activeRuleset) {
            $query->leftJoin('beneficiary_priorities', function ($join) use ($programKey) {
                $join->on('beneficiary_priorities.senior_id', '=', 'seniors.id')
                    ->where('beneficiary_priorities.program_key', '=', $programKey);
            })->addSelect(
                'beneficiary_priorities.id as assessment_id',
                'beneficiary_priorities.score',
                'beneficiary_priorities.priority_band',
                'beneficiary_priorities.reasons',
                'beneficiary_priorities.missing_data',
                'beneficiary_priorities.eligibility_status',
                'beneficiary_priorities.eligibility_reasons',
                'beneficiary_priorities.data_quality_flags',
                'beneficiary_priorities.explanation',
                'beneficiary_priorities.rule_version',
                'beneficiary_priorities.ruleset_hash',
                'beneficiary_priorities.calculated_at'
            );

            if ($assessmentStatus === 'assessed') {
                $query->whereNotNull('beneficiary_priorities.id')
                    ->where('beneficiary_priorities.rule_version', $activeRuleset['version'])
                    ->where('beneficiary_priorities.ruleset_hash', $activeRuleset['hash'])
                    ->where('beneficiary_priorities.missing_data', '[]')
                    ->where(function ($builder) {
                        $builder->whereNull('beneficiary_priorities.data_quality_flags')
                            ->orWhere('beneficiary_priorities.data_quality_flags', '[]');
                    });
            } elseif ($assessmentStatus === 'incomplete') {
                $query->whereNotNull('beneficiary_priorities.id')
                    ->where('beneficiary_priorities.rule_version', $activeRuleset['version'])
                    ->where('beneficiary_priorities.ruleset_hash', $activeRuleset['hash'])
                    ->where(function ($builder) {
                        $builder->whereNull('beneficiary_priorities.missing_data')
                            ->orWhere('beneficiary_priorities.missing_data', '<>', '[]')
                            ->orWhere(function ($quality) {
                                $quality->whereNotNull('beneficiary_priorities.data_quality_flags')
                                    ->where('beneficiary_priorities.data_quality_flags', '<>', '[]');
                            });
                    });
            } elseif ($assessmentStatus === 'outdated') {
                $query->whereNotNull('beneficiary_priorities.id')
                    ->where(function ($builder) use ($activeRuleset) {
                        $builder->where('beneficiary_priorities.rule_version', '<>', $activeRuleset['version'])
                            ->orWhere('beneficiary_priorities.ruleset_hash', '<>', $activeRuleset['hash'])
                            ->orWhereNull('beneficiary_priorities.ruleset_hash');
                    });
            } elseif ($assessmentStatus === 'not_assessed') {
                $query->whereNull('beneficiary_priorities.id');
            }
        } else {
            $query->leftJoin('beneficiary_priorities', function ($join) use ($programKey) {
                $join->on('beneficiary_priorities.senior_id', '=', 'seniors.id')
                    ->where('beneficiary_priorities.program_key', '=', $programKey);
            })->addSelect(
                'beneficiary_priorities.id as assessment_id',
                'beneficiary_priorities.score',
                'beneficiary_priorities.priority_band',
                'beneficiary_priorities.reasons',
                'beneficiary_priorities.missing_data',
                'beneficiary_priorities.eligibility_status',
                'beneficiary_priorities.eligibility_reasons',
                'beneficiary_priorities.data_quality_flags',
                'beneficiary_priorities.explanation',
                'beneficiary_priorities.rule_version',
                'beneficiary_priorities.ruleset_hash',
                'beneficiary_priorities.calculated_at'
            );
            if ($assessmentStatus === 'not_assessed') {
                $query->whereNull('beneficiary_priorities.id');
            } elseif ($assessmentStatus === 'outdated') {
                $query->whereNotNull('beneficiary_priorities.id');
            } elseif (in_array($assessmentStatus, ['assessed', 'incomplete'], true)) {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('barangay_id')) {
            $query->where('seniors.barangay_id', $request->barangay_id);
        }

        if ($request->filled('priority_band') && $activeRuleset) {
            $query->where('beneficiary_priorities.priority_band', $request->priority_band);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($builder) use ($search) {
                $builder->where('seniors.last_name', 'like', "%{$search}%")
                    ->orWhere('seniors.first_name', 'like', "%{$search}%")
                    ->orWhere('seniors.osca_id_no', 'like', "%{$search}%");
            });
        }

        $verifiedIpSql = BeneficiaryPrioritizationService::verifiedIpSql();
        $ipFilter = $request->input('ip');
        $ipCounts = [
            'verified' => (clone $query)->whereRaw($verifiedIpSql)->count(),
            'unverified' => (clone $query)->where('seniors.ip_status', 'Yes')->whereRaw("NOT {$verifiedIpSql}")->count(),
            'unknown' => (clone $query)->where(fn ($q) => $q->whereNull('seniors.ip_status')->orWhere('seniors.ip_status', ''))->count(),
        ];
        $query->when($ipFilter === 'verified', fn ($q) => $q->whereRaw($verifiedIpSql))
            ->when($ipFilter === 'unverified', fn ($q) => $q->where('seniors.ip_status', 'Yes')->whereRaw("NOT {$verifiedIpSql}"))
            ->when($ipFilter === 'unknown', fn ($q) => $q->where(fn ($sub) => $sub->whereNull('seniors.ip_status')->orWhere('seniors.ip_status', '')));

        $ranking = $query
            ->orderByRaw("CASE WHEN {$verifiedIpSql} THEN 0 ELSE 1 END")
            ->orderByRaw('CASE WHEN seniors.birthdate IS NULL THEN 1 ELSE 0 END')
            ->orderBy('seniors.birthdate')
            ->orderByDesc('seniors.age')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->paginate(20)
            ->withQueryString();

        $ranking->getCollection()->transform(function ($priority) use ($activeRuleset) {
            if ($priority->birthdate) {
                $priority->age = \Illuminate\Support\Carbon::parse($priority->birthdate)->age;
            }

            $rulesetMatches = $activeRuleset
                && $priority->assessment_id
                && $priority->rule_version === $activeRuleset['version']
                && hash_equals($activeRuleset['hash'], (string) $priority->ruleset_hash);
            $priority->assessment_status = !$priority->assessment_id
                ? 'not_assessed'
                : (!$rulesetMatches
                    ? 'outdated'
                    : (($priority->missing_data && $priority->missing_data !== '[]')
                        || ($priority->data_quality_flags && $priority->data_quality_flags !== '[]')
                        ? 'incomplete'
                        : 'assessed'));
            if (!$rulesetMatches) {
                $priority->score = null;
                $priority->priority_band = null;
                $priority->reasons = '[]';
                $priority->missing_data = '[]';
                $priority->eligibility_reasons = json_encode([
                    'No current assessment exists under the active approved ruleset.',
                ]);
                $priority->data_quality_flags = '[]';
                $priority->explanation = 'Refresh assessments after an approved policy is available.';
                $priority->calculated_at = null;
            }
            $priority->reasons = json_decode($priority->reasons ?: '[]', true) ?: [];
            $priority->missing_data = json_decode($priority->missing_data ?: '[]', true) ?: [];
            $priority->eligibility_reasons = json_decode($priority->eligibility_reasons ?: '[]', true) ?: [];
            $priority->data_quality_flags = json_decode($priority->data_quality_flags ?: '[]', true) ?: [];

            return $priority;
        });

        $barangays = DB::table('barangays')->orderBy('name')->get();
        $summaryQuery = DB::table('beneficiary_priorities')
            ->join('seniors', 'beneficiary_priorities.senior_id', '=', 'seniors.id')
            ->where('beneficiary_priorities.program_key', $programKey)
            ->where('seniors.status', 'Approved')
            ->where('seniors.active', 1)
            ->where('seniors.is_deceased', 0)
            ->when($activeRuleset, fn ($builder) => $builder
                ->where('beneficiary_priorities.rule_version', $activeRuleset['version'])
                ->where('beneficiary_priorities.ruleset_hash', $activeRuleset['hash']))
            ->when(!$activeRuleset, fn ($builder) => $builder->whereRaw('1 = 0'));
        $summary = [
            'total' => (clone $summaryQuery)->count(),
            'high' => (clone $summaryQuery)->where('priority_band', 'High')->count(),
            'medium' => (clone $summaryQuery)->where('priority_band', 'Medium')->count(),
            'low' => (clone $summaryQuery)->where('priority_band', 'Low')->count(),
        ];
        $policyStatus = $activeRuleset ? 'approved' : 'review_required';
        $lastRankingRun = DB::table('dss_ranking_runs')
            ->where('program_key', $programKey)
            ->when($activeRuleset, fn ($builder) => $builder->where('ruleset_version', $activeRuleset['version']))
            ->when(!$activeRuleset, fn ($builder) => $builder->whereRaw('1 = 0'))
            ->latest('created_at')
            ->first();

        return view('admin.head.beneficiary-ranking', compact(
            'ipCounts',
            'ipFilter',
            'ranking',
            'barangays',
            'programs',
            'programKey',
            'summary',
            'policyStatus',
            'lastRankingRun',
            'assessmentStatus',
            'activeRuleset'
        ));
    }

    public function refreshDssRanking(Request $request, BeneficiaryPrioritizationService $prioritization)
    {
        $request->validate([
            'program_key' => 'required|in:' . implode(',', array_keys(config('decision_support.programs'))),
        ]);

        $programKey = $request->input('program_key');
        $activeRuleset = $prioritization->activeRuleset($programKey);
        if (!$activeRuleset) {
            return redirect()
                ->route('admin.head.dss_policy')
                ->withErrors(['policy' => 'A current approved ruleset is required before official DSS assessments can be generated.']);
        }

        $count = $prioritization->refreshApprovedRankings($programKey);

        DB::table('dss_ranking_runs')->insert([
            'program_key' => null,
            'actor_id' => session('admin_id'),
            'beneficiary_count' => $count,
            'ruleset_version' => $activeRuleset['version'],
            'created_at' => now(),
        ]);

        return redirect()
            ->route('admin.head.beneficiary_ranking', ['program_key' => $programKey])
            ->with('success', "DSS ranking refreshed for {$count} active, approved senior(s).");
    }

    public function dssPolicy(BeneficiaryPrioritizationService $prioritization)
    {
        $programs = config('decision_support.programs');
        $policyStatuses = [];
        $proposedRulesets = [];
        $activeRulesets = [];
        foreach ($programs as $programKey => $program) {
            $policyStatuses[$programKey] = $prioritization->policyStatus($programKey);
            $proposedRulesets[$programKey] = $prioritization->proposedRuleset($programKey);
            $activeRulesets[$programKey] = $prioritization->activeRuleset($programKey);
        }
        $policyApprovals = DB::table('dss_policy_approvals')
            ->leftJoin('admins', 'dss_policy_approvals.approved_by', '=', 'admins.id')
            ->select('dss_policy_approvals.*', 'admins.full_name as approver_name')
            ->orderByDesc('dss_policy_approvals.id')
            ->limit(30)
            ->get();

        return view('admin.head.dss-policy', compact(
            'programs',
            'policyStatuses',
            'proposedRulesets',
            'activeRulesets',
            'policyApprovals'
        ));
    }

    public function approveDssPolicy(Request $request, BeneficiaryPrioritizationService $prioritization)
    {
        $validated = $request->validate([
            'program_key' => 'required|in:' . implode(',', array_keys(config('decision_support.programs'))),
            'notes' => 'required|string|min:10|max:2000',
            'approval_reference' => 'required|string|min:3|max:255',
            'policy_reviewed' => 'required|accepted',
            'weights' => 'required|array',
            'weights.*' => 'required|integer|min:0|max:100',
            'priority_bands' => 'required|array',
            'priority_bands.high' => 'required|integer|min:1|max:100',
            'priority_bands.medium' => 'required|integer|min:0|max:99',
            'thresholds' => 'required|array',
            'thresholds.age_minimum' => 'required|integer|min:0|max:120',
            'thresholds.application_waiting_days' => 'required|integer|min:0|max:3650',
            'assistance_terms_csv' => 'nullable|string|max:1000',
            'low_income_terms_csv' => 'required|string|max:1000',
            'other_income_terms_csv' => 'required|string|max:1000',
        ]);

        $programKey = $request->input('program_key');
        $weights = [];
        foreach (array_keys(config('decision_support.weights')) as $key) {
            $weights[$key] = (int) ($validated['weights'][$key] ?? -1);
        }
        $payload = [
            'weights' => $weights,
            'thresholds' => [
                'age_minimum' => (int) $validated['thresholds']['age_minimum'],
                'application_waiting_days' => (int) $validated['thresholds']['application_waiting_days'],
            ],
            'priority_bands' => [
                'high' => (int) $validated['priority_bands']['high'],
                'medium' => (int) $validated['priority_bands']['medium'],
            ],
            'assistance_terms' => $this->parseDssTerms($validated['assistance_terms_csv'] ?? ''),
            'low_income_terms' => $this->parseDssTerms($validated['low_income_terms_csv']),
            'other_income_terms' => $this->parseDssTerms($validated['other_income_terms_csv']),
        ];

        if (array_diff(array_keys($validated['weights']), array_keys($weights)) !== []
            || !$prioritization->validRuleset($payload, $programKey)) {
            return back()->withErrors([
                'weights' => 'The submitted ruleset is incomplete or invalid. Review every score weight and priority cutoff.',
            ])->withInput();
        }

        $lastVersion = DB::table('dss_policy_approvals')
            ->where('program_key', $programKey)
            ->orderByDesc('id')
            ->value('ruleset_version');
        preg_match('/-v(\d+)$/', (string) $lastVersion, $versionMatch);
        preg_match('/-v(\d+)$/', (string) config('decision_support.ruleset_version'), $configuredVersionMatch);
        $versionNumber = max((int) ($versionMatch[1] ?? 0), (int) ($configuredVersionMatch[1] ?? 1));
        $rulesetVersion = 'osca-dss-v' . ($lastVersion ? $versionNumber + 1 : $versionNumber);

        DB::table('dss_policy_approvals')->insert([
            'program_key' => $programKey,
            'ruleset_version' => $rulesetVersion,
            'ruleset_hash' => $prioritization->hashRulesetPayload($payload),
            'ruleset_payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'status' => 'approved',
            'approved_by' => session('admin_id'),
            'notes' => $request->input('notes'),
            'approval_reference' => $validated['approval_reference'],
            'approved_at' => now(),
            'created_at' => now(),
        ]);

        return redirect()
            ->route('admin.head.dss_policy')
            ->with('success', "Approved {$rulesetVersion} for " . config("decision_support.programs.{$programKey}.label") . '.');
    }

    private function parseDssTerms(string $terms): array
    {
        return array_values(array_unique(array_filter(
            array_map('trim', preg_split('/[\r\n,]+/', $terms) ?: []),
            fn ($term) => $term !== ''
        )));
    }

    public function dssReports(Request $request, BeneficiaryPrioritizationService $prioritization)
    {
        $programs = config('decision_support.programs');
        $programKey = $request->input('program_key', 'general');
        if (!isset($programs[$programKey])) {
            $programKey = 'general';
        }

        $activeRuleset = $prioritization->activeRuleset($programKey);
        $summary = ['total' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'incomplete' => 0];
        $barangayDistribution = collect();
        $assistanceNeeds = collect();

        if ($activeRuleset) {
            $base = DB::table('beneficiary_priorities')
                ->join('seniors', 'beneficiary_priorities.senior_id', '=', 'seniors.id')
                ->where('beneficiary_priorities.program_key', $programKey)
                ->where('beneficiary_priorities.rule_version', $activeRuleset['version'])
                ->where('beneficiary_priorities.ruleset_hash', $activeRuleset['hash'])
                ->where('seniors.status', 'Approved')
                ->where('seniors.active', 1)
                ->where('seniors.is_deceased', 0);
            $summary['total'] = (clone $base)->count();
            foreach (['high' => 'High', 'medium' => 'Medium', 'low' => 'Low'] as $key => $band) {
                $summary[$key] = (clone $base)->where('beneficiary_priorities.priority_band', $band)->count();
            }
            $summary['incomplete'] = (clone $base)->where(function ($builder) {
                $builder->whereNull('beneficiary_priorities.missing_data')
                    ->orWhere('beneficiary_priorities.missing_data', '<>', '[]')
                    ->orWhere(function ($quality) {
                        $quality->whereNotNull('beneficiary_priorities.data_quality_flags')
                            ->where('beneficiary_priorities.data_quality_flags', '<>', '[]');
                    });
            })->count();

            $barangayDistribution = (clone $base)
                ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
                ->selectRaw("COALESCE(barangays.name, 'Unassigned') as barangay_name")
                ->selectRaw('COUNT(*) as total')
                ->selectRaw("SUM(CASE WHEN beneficiary_priorities.priority_band = 'High' THEN 1 ELSE 0 END) as high")
                ->selectRaw("SUM(CASE WHEN beneficiary_priorities.priority_band = 'Medium' THEN 1 ELSE 0 END) as medium")
                ->selectRaw("SUM(CASE WHEN beneficiary_priorities.priority_band = 'Low' THEN 1 ELSE 0 END) as low")
                ->groupBy('barangays.name')
                ->orderBy('barangay_name')
                ->get();

            $assistanceNeeds = DB::table('senior_assistances')
                ->join('seniors', 'senior_assistances.senior_id', '=', 'seniors.id')
                ->join('beneficiary_priorities', function ($join) use ($programKey, $activeRuleset) {
                    $join->on('beneficiary_priorities.senior_id', '=', 'seniors.id')
                        ->where('beneficiary_priorities.program_key', '=', $programKey)
                        ->where('beneficiary_priorities.rule_version', '=', $activeRuleset['version'])
                        ->where('beneficiary_priorities.ruleset_hash', '=', $activeRuleset['hash']);
                })
                ->where('seniors.status', 'Approved')
                ->where('seniors.active', 1)
                ->where('seniors.is_deceased', 0)
                ->where(function ($builder) {
                    $builder->where('senior_assistances.needed_gov', 1)
                        ->orWhere('senior_assistances.needed_ngo', 1);
                })
                ->when($programKey !== 'general', function ($builder) use ($activeRuleset) {
                    $terms = $activeRuleset['payload']['assistance_terms'];
                    if ($terms === []) {
                        return $builder->whereRaw('1 = 0');
                    }

                    return $builder->where(function ($matching) use ($terms) {
                        foreach ($terms as $term) {
                            $escapedTerm = strtr(strtolower($term), [
                                '!' => '!!',
                                '%' => '!%',
                                '_' => '!_',
                            ]);
                            $matching->orWhereRaw(
                                "LOWER(senior_assistances.assistance_type) LIKE ? ESCAPE '!'",
                                ['%' . $escapedTerm . '%']
                            );
                        }
                    });
                })
                ->select('senior_assistances.assistance_type')
                ->selectRaw('COUNT(DISTINCT seniors.id) as senior_count')
                ->groupBy('senior_assistances.assistance_type')
                ->orderByDesc('senior_count')
                ->get();
        }

        return view('admin.head.dss-reports', compact(
            'programs',
            'programKey',
            'activeRuleset',
            'summary',
            'barangayDistribution',
            'assistanceNeeds'
        ));
    }

    public function headSeniors(Request $request)
    {
        $barangayTab = $request->input('barangay', 'all');
        $query = DB::table('seniors')
            ->leftJoin(
                'barangays',
                'seniors.barangay_id',
                '=',
                'barangays.id'
            )
            ->select(
                'seniors.*',
                'barangays.name as barangay_name'
            );

        if ($barangayTab !== 'all') {
            $query->where('seniors.barangay_id', $barangayTab);
        }

        if ($request->input('birthday') === 'today') {
            $query->where('seniors.active', 1)
                ->where(fn ($q) => $q->whereNull('seniors.is_deceased')->orWhere('seniors.is_deceased', 0))
                ->whereMonth('seniors.birthdate', today()->month)
                ->whereDay('seniors.birthdate', today()->day);
        }

        if ($request->filled('gender')) {
            $query->where(
                'seniors.gender',
                $request->gender
            );
        }

        if ($request->filled('status')) {
            if ($request->status === 'Other') {
                $query->where(function ($q) {
                    $q->whereNull('seniors.status')
                        ->orWhereNotIn('seniors.status', self::SENIOR_LIST_MAIN_STATUSES);
                });
            } else {
                $query->where(
                    'seniors.status',
                    $request->status
                );
            }
        }

        if ($request->filled('age_group')) {
            $ageSql = 'COALESCE(TIMESTAMPDIFF(YEAR, seniors.birthdate, CURDATE()), seniors.age)';
            match ($request->age_group) {
                '60-69' => $query->whereRaw("{$ageSql} BETWEEN 60 AND 69"),
                '70-79' => $query->whereRaw("{$ageSql} BETWEEN 70 AND 79"),
                '80-89' => $query->whereRaw("{$ageSql} BETWEEN 80 AND 89"),
                '90+' => $query->whereRaw("{$ageSql} >= 90"),
                default => null,
            };
        }

        foreach (['social_pensioner', 'ip_status', 'sss_gsis_pvao'] as $yesNoColumn) {
            if (in_array($request->input($yesNoColumn), ['Yes', 'No'], true)) {
                $query->where("seniors.{$yesNoColumn}", $request->input($yesNoColumn));
            }
        }

        if ($request->filled('barangay_id')) {
            $query->where(
                'seniors.barangay_id',
                $request->barangay_id
            );
        }

        if ($request->filled('has_osca_id')) {
            $query->where(
                'seniors.has_osca_id',
                $request->has_osca_id
            );
        }

        if ($request->filled('is_pwd')) {
            $query->where('seniors.is_pwd', (int) $request->input('is_pwd'));
        }

        if ($request->filled('active')) {
            $query->where('seniors.active', (int) $request->input('active'));
        }

        if ($request->filled('is_deceased')) {
            $query->where('seniors.is_deceased', (int) $request->input('is_deceased'));
        }

        if ($request->filled('search')) {
            $s = $request->search;

            $query->where(function ($q) use ($s) {
                $q->where(
                    'seniors.last_name',
                    'like',
                    "%{$s}%"
                )
                ->orWhere(
                    'seniors.first_name',
                    'like',
                    "%{$s}%"
                )
                ->orWhere(
                    'seniors.osca_id_no',
                    'like',
                    "%{$s}%"
                );
            });
        }

        $seniors = $query
            ->orderBy('seniors.last_name')
            ->paginate(20)
            ->withQueryString();

        $barangays = DB::table('barangays')
            ->orderBy('name')
            ->get();

        $barangayCountQuery = DB::table('seniors');
        if ($request->filled('search')) {
            $search = $request->search;
            $barangayCountQuery->where(function ($q) use ($search) {
                $q->where('last_name', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('osca_id_no', 'like', "%{$search}%");
            });
        }

        $barangayCounts = (clone $barangayCountQuery)
            ->selectRaw('barangay_id, count(*) as total')
            ->groupBy('barangay_id')
            ->pluck('total', 'barangay_id');

        $allSeniorsCount = $barangayCounts->sum();

        // Same status breakdown as the head dashboard banners.
        $summary = app(\App\Services\SeniorDashboardSummary::class)->build();

        return view(
            'admin.head.seniors.index',
            compact(
                'seniors',
                'barangays',
                'summary',
                'barangayTab',
                'barangayCounts',
                'allSeniorsCount'
            )
        );
    }

    public function showSenior($id)
    {
        $senior = DB::table('seniors')
            ->where('id', $id)
            ->first();

        if (!$senior) {
            return redirect()
                ->route('admin.head.seniors')
                ->with('error', 'Senior not found.');
        }

        $barangay = DB::table('barangays')
            ->where('id', $senior->barangay_id)
            ->first();

        $illnesses = DB::table('senior_illnesses')
            ->where('senior_id', $id)
            ->get();

        $assistances = DB::table('senior_assistances')
            ->where('senior_id', $id)
            ->get();

        $documents = DB::table('senior_documents')
            ->where('senior_id', $id)
            ->get();

        $serviceHistory = DB::table('service_applications')
            ->where('senior_id', $id)
            ->orderByDesc('created_at')
            ->get();

        $statusHistory = DB::table('senior_status_logs')
            ->where('senior_id', $id)
            ->orderByDesc('created_at')
            ->get();

        $accountHistory = collect(
            DB::table('system_activity_logs')
                ->where('target_type', 'senior')
                ->where('target_id', $id)
                ->orderByDesc('created_at')
                ->get()
        )
            ->map(function ($log) {
                $label = match ($log->action ?? null) {
                    'created_account' => 'Account created',
                    'updated_account' => 'Account updated',
                    'activated_account' => 'Account activated',
                    'deactivated_account' => 'Account deactivated',
                    'reset_password' => 'Password reset',
                    'updated_settings' => 'Settings updated',
                    default => str_replace('_', ' ', ucwords($log->action ?? 'Account update')),
                };

                return [
                    'title' => $label,
                    'description' => $log->description ?? 'No details provided.',
                    'date' => $log->created_at,
                    'tone' => 'neutral',
                ];
            })
            ->merge(
                $statusHistory->map(function ($log) {
                    return [
                        'title' => 'Status updated',
                        'description' => trim(($log->old_status ?? '—') . ' → ' . ($log->new_status ?? '—')),
                        'date' => $log->created_at,
                        'tone' => 'success',
                    ];
                })
            )
            ->sortByDesc(function ($item) {
                return $item['date'];
            })
            ->take(12)
            ->values();

        return view(
            'admin.head.seniors.show',
            compact(
                'senior',
                'barangay',
                'illnesses',
                'assistances',
                'documents',
                'serviceHistory',
                'accountHistory'
            )
        );
    }

    public function editSenior($id)
    {
        $senior = DB::table('seniors')->find($id);

        if (!$senior) {
            return redirect()
                ->route('admin.head.seniors')
                ->with('error', 'Senior not found.');
        }

        $barangays = DB::table('barangays')
            ->orderBy('name')
            ->get();

        return view(
            'admin.head.seniors.edit',
            compact('senior', 'barangays')
        );
    }

    public function updateSenior(Request $request, $id)
    {
        $senior = DB::table('seniors')->where('id', $id)->first();
        abort_if(!$senior, 404);

        DB::table('seniors')
            ->where('id', $id)
            ->update([
                'last_name'    => $request->last_name,
                'first_name'   => $request->first_name,
                'middle_name'  => $request->middle_name,
                'birthdate'    => $request->birthdate,
                'birthplace'   => $request->birthplace,
                'gender'       => $request->gender,
                'civil_status' => $request->civil_status,
                'spouse_name'  => $request->spouse_name,
                'phone'        => $request->phone,
                'email'        => $request->email,
                'updated_at'   => now(),
            ]);

            app(AuditLogService::class)->log(
                'updated_senior_profile',
                'senior',
                $id,
                trim(($senior->first_name ?? '') . ' ' . ($senior->last_name ?? '')),
                'Head Admin updated the senior profile.'
            );

        return redirect()
            ->route('admin.head.seniors')
            ->with('success', 'Senior information updated.');
    }

    public function approveSenior($id)
    {
        $senior = DB::table('seniors')->where('id', $id)->first();
        abort_if(!$senior, 404);
        if ((int) $senior->is_deceased === 1) {
            return back()->withErrors(['senior' => 'A record marked deceased cannot be approved.']);
        }

        $oldStatus = DB::table('seniors')
            ->where('id', $id)
            ->value('status');

        DB::table('seniors')
            ->where('id', $id)
            ->update([
                'has_osca_id' => 1,
                'osca_id_no'  => $senior->osca_id_no ?: strtoupper(
                    'OSCA-' . str_pad($id, 6, '0', STR_PAD_LEFT)
                ),
                'osca_id_normalized' => strtoupper(preg_replace(
                    '/[^a-z0-9]/i',
                    '',
                    $senior->osca_id_no ?: 'OSCA-' . str_pad($id, 6, '0', STR_PAD_LEFT)
                )),
                'status'      => 'Approved',
                'active'      => 1,
                'is_validated' => 1,
                'is_deceased' => 0,
                'updated_at'  => now(),
            ]);

        SeniorStatusLog::create([
            'senior_id'  => $id,
            'old_status' => $oldStatus,
            'new_status' => 'Approved',
            'reason'     => null,
            'changed_by' => session('admin_id'),
        ]);

        app(AuditLogService::class)->log(
            'approved_senior',
            'senior',
            $id,
            trim(($senior->first_name ?? '') . ' ' . ($senior->last_name ?? '')),
            "Status: {$oldStatus} -> Approved."
        );

        if (!empty($senior->email)) {
            try {
                Mail::to($senior->email)->send(new SeniorStatusChangedMail(Senior::findOrFail($id), 'Approved'));
            } catch (\Throwable $e) {
                Log::warning('Approval email could not be sent to senior #' . $id . ': ' . $e->getMessage());
            }
        }

        return redirect()
            ->route('admin.head.seniors')
            ->with(
                'success',
                'Senior approved and OSCA ID assigned.'
            );
    }

    public function rejectSenior(Request $request, $id)
    {
        $request->validate([
            'reject_reason' => 'required|string|max:500',
        ]);

        $oldStatus = DB::table('seniors')
            ->where('id', $id)
            ->value('status');
        $senior = DB::table('seniors')->where('id', $id)->first();
        abort_if(!$senior, 404);

        DB::table('seniors')
            ->where('id', $id)
            ->update([
                'status'        => 'Rejected',
                'active'        => 0,
                'reject_reason' => $request->reject_reason,
                'updated_at'    => now(),
            ]);

        if (!empty($senior->email)) {
            try {
                Mail::to($senior->email)->send(new SeniorStatusChangedMail(Senior::findOrFail($id), 'Rejected', $request->reject_reason));
            } catch (\Throwable $e) {
                Log::warning('Rejection email could not be sent to senior #' . $id . ': ' . $e->getMessage());
            }
        }

        SeniorStatusLog::create([
            'senior_id'  => $id,
            'old_status' => $oldStatus,
            'new_status' => 'Rejected',
            'reason'     => $request->reject_reason,
            'changed_by' => session('admin_id'),
        ]);

        app(AuditLogService::class)->log(
            'rejected_senior',
            'senior',
            $id,
            trim(($senior->first_name ?? '') . ' ' . ($senior->last_name ?? '')),
            "Status: {$oldStatus} -> Rejected. Dahilan: {$request->reject_reason}"
        );

        return redirect()
            ->route('admin.head.seniors')
            ->with(
                'success',
                'Senior registration rejected.'
            );
    }

    // =========================================================
    // ADMIN ACCOUNTS
    // =========================================================

    public function accountsIndex(Request $request)
    {
        $roleSummary = [
            'head_admin'     => DB::table('admins')
                ->where('role', 'head_admin')
                ->count(),

            'encoder'        => DB::table('admins')
                ->where('role', 'encoder')
                ->count(),

            'staff'          => DB::table('admins')
                ->where('role', 'staff')
                ->count(),

            'barangay_admin' => DB::table('barangay_admin_accounts')
                ->whereNull('archived_at')
                ->count(),
        ];

        $adminsQuery = DB::table('admins')->select(
            'id',
            'username',
            DB::raw(
                "COALESCE(full_name, username) as display_name"
            ),
            'role',
            DB::raw(
                "COALESCE(active, 1) as active"
            ),
            'created_at',
            DB::raw("'admins' as source_table")
        );

        $barangayQuery = DB::table('barangay_admin_accounts')->whereNull('archived_at')->select(
            'id',
            'username',
            'brgy_staff_name as display_name',
            DB::raw("'barangay_admin' as role"),
            DB::raw(
                "CASE WHEN status = 'Active' THEN 1 ELSE 0 END as active"
            ),
            'created_at',
            DB::raw(
                "'barangay_admin_accounts' as source_table"
            )
        );

        $accounts = $adminsQuery
            ->unionAll($barangayQuery)
            ->orderByDesc('created_at')
            ->get();

        if ($request->filled('role')) {
            $accounts = $accounts
                ->where('role', $request->role)
                ->values();
        }

        if ($request->filled('q')) {
            $search = strtolower($request->q);

            $accounts = $accounts
                ->filter(function ($a) use ($search) {
                    return str_contains(
                        strtolower($a->display_name),
                        $search
                    )
                    || str_contains(
                        strtolower($a->username),
                        $search
                    );
                })
                ->values();
        }

        return view(
            'admin.head.accounts.index',
            compact('accounts', 'roleSummary')
        );
    }

    public function createAccountForm()
    {
        return view('admin.head.accounts.create');
    }

    public function storeAccount(Request $request)
    {
        $request->validate([
            'full_name' => 'required|string|max:150',
            'username'  => ['required', 'string', 'max:100', 'unique:admins,username', 'unique:barangay_admin_accounts,username'],
            'password'  => 'required|string|min:6|confirmed',
            'role'      => 'required|in:head_admin,encoder,staff',
        ]);

        DB::table('admins')->insert([
            'full_name'  => $request->full_name,
            'username'   => $request->username,
            'password'   => Hash::make($request->password),
            'role'       => $request->role,
            'active'     => 1,
            'created_at' => now(),
        ]);

        return redirect()
            ->route('admin.head.accounts')
            ->with(
                'success',
                'Created the new '
                . str_replace('_', ' ', $request->role)
                . ' account.'
            );
    }

    /** Accounts the OSCA Head creates and manages; the others belong to the System Admin. */
    private const HEAD_MANAGED_ROLES = ['head_admin', 'encoder', 'staff'];

    public function toggleAccountStatus($id)
    {
        $account = DB::table('admins')->where('id', $id)->whereIn('role', self::HEAD_MANAGED_ROLES)->first();

        if (!$account) {
            return redirect()
                ->route('admin.head.accounts')
                ->with('error', 'Account not found.');
        }

        if (
            $account->id == session('admin_id')
            && $account->active
        ) {
            return redirect()
                ->route('admin.head.accounts')
                ->with(
                    'error',
                    'You cannot deactivate your own account.'
                );
        }

        DB::table('admins')
            ->where('id', $id)
            ->update([
                'active' => $account->active ? 0 : 1,
            ]);

        return redirect()
            ->route('admin.head.accounts')
            ->with(
                'success',
                $account->active
                    ? 'Account deactivated.'
                    : 'Account reactivated.'
            );
    }

    /** What a Staff account may see or print beyond its view-only records (Head Admin only). */
    public function updateStaffAccess(Request $request, int $id)
    {
        $account = DB::table('admins')->where('id', $id)->where('role', 'staff')->first();
        abort_unless($account, 404);
        $data = $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', \Illuminate\Validation\Rule::in(array_keys(\App\Services\StaffPermissions::ALL))],
        ]);

        \App\Services\StaffPermissions::save($id, $data['permissions'] ?? []);
        app(AuditLogService::class)->log('staff_access_updated', 'admin', $id, $account->full_name ?? $account->username,
            'Staff access: ' . (implode(', ', $data['permissions'] ?? []) ?: 'view only'));

        return back()->with('success', 'Access updated for ' . ($account->full_name ?? $account->username) . '.');
    }

    public function resetAccountPassword(Request $request, $id)
    {
        $request->validate([
            'password' => 'required|string|min:6'
        ]);
        // Only Head, Encoder and Staff accounts; the System Admin resets the others.
        abort_unless(DB::table('admins')->where('id', $id)->whereIn('role', self::HEAD_MANAGED_ROLES)->exists(), 404);

        DB::table('admins')
            ->where('id', $id)
            ->update([
                'password' => Hash::make($request->password),
            ]);

        return redirect()
            ->route('admin.head.accounts')
            ->with(
                'success',
                'Password reset.'
            );
    }

    // =========================================================
    // BARANGAY ADMINS
    // =========================================================

    public function barangayAdmins(Request $request)
    {
        $query = DB::table('barangay_admin_accounts')
            ->join(
                'barangays',
                'barangay_admin_accounts.barangay_id',
                '=',
                'barangays.id'
            )
            ->select(
                'barangay_admin_accounts.id',
                'barangay_admin_accounts.username',
                'barangay_admin_accounts.brgy_staff_name',
                'barangay_admin_accounts.email',
                'barangay_admin_accounts.phone',
                'barangay_admin_accounts.role',
                'barangay_admin_accounts.status',
                'barangays.name as barangay',
                'barangay_admin_accounts.barangay_id'
            )
            ->whereNull('barangay_admin_accounts.archived_at');

        if ($request->filled('barangay')) {
            $query->where(
                'barangays.name',
                'like',
                '%' . $request->barangay . '%'
            );
        }

        if ($request->filled('brgy_staff_name')) {
            $query->where(
                'barangay_admin_accounts.brgy_staff_name',
                'like',
                '%' . $request->brgy_staff_name . '%'
            );
        }

        $admins = $query
            ->orderBy('barangays.name')
            ->paginate(20)
            ->withQueryString();

        return view(
            'admin.head.barangay_admin.index',
            ['admins' => $admins, 'showArchived' => false]
        );
    }

    public function archivedBarangayAdmins()
    {
        $admins = DB::table('barangay_admin_accounts')
            ->join('barangays', 'barangay_admin_accounts.barangay_id', '=', 'barangays.id')
            ->select(
                'barangay_admin_accounts.id',
                'barangay_admin_accounts.username',
                'barangay_admin_accounts.brgy_staff_name',
                'barangay_admin_accounts.email',
                'barangay_admin_accounts.phone',
                'barangay_admin_accounts.role',
                'barangay_admin_accounts.status',
                'barangay_admin_accounts.archived_at',
                'barangays.name as barangay',
                'barangay_admin_accounts.barangay_id'
            )
            ->whereNotNull('barangay_admin_accounts.archived_at')
            ->orderByDesc('barangay_admin_accounts.archived_at')
            ->paginate(20);

        return view(
            'admin.head.barangay_admin.index',
            ['admins' => $admins, 'showArchived' => true]
        );
    }

    public function editBarangayAdmin($id)
    {
        $admin = DB::table('barangay_admin_accounts')
            ->whereNull('archived_at')
            ->find($id);

        if (!$admin) {
            return redirect()
                ->route('admin.head.barangay_admin')
                ->with('error', 'Admin not found.');
        }

        return view(
            'admin.head.barangay_admin.edit',
            compact('admin')
        );
    }

    public function updateBarangayAdmin(Request $request, $id)
    {
        $admin = DB::table('barangay_admin_accounts')->whereNull('archived_at')->find($id);
        abort_if(!$admin, 404);

        DB::table('barangay_admin_accounts')->where('id', $id)
            ->update([
                'brgy_staff_name' => $request->brgy_staff_name,
                'email'           => $request->email,
                'phone'           => $request->phone,
            ]);

        return redirect()
            ->route('admin.head.barangay_admin')
            ->with(
                'success',
                'Barangay admin updated.'
            );
    }

    public function resetPasswordBarangayAdmin(
        Request $request,
        $id
    ) {
        $request->validate([
            'password' => 'required|string|min:6'
        ]);

        abort_if(!DB::table('barangay_admin_accounts')->whereNull('archived_at')->where('id', $id)->exists(), 404);

        DB::table('barangay_admin_accounts')->where('id', $id)
            ->update([
                'password' => Hash::make($request->password),
            ]);

        return redirect()
            ->route('admin.head.barangay_admin')
            ->with(
                'success',
                'Password reset successfully.'
            );
    }

    public function activateBarangayAdmin($id)
    {
        $account = DB::table('barangay_admin_accounts')->whereNull('archived_at')->find($id);
        abort_if(!$account, 404);

        DB::table('barangay_admin_accounts')
            ->where('id', $id)
            ->update([
                'status' => 'Active'
            ]);

        return redirect()
            ->route('admin.head.barangay_admin')
            ->with(
                'success',
                'Account activated.'
            );
    }

    public function deactivateBarangayAdmin($id)
    {
        $account = DB::table('barangay_admin_accounts')->whereNull('archived_at')->find($id);
        abort_if(!$account, 404);

        DB::table('barangay_admin_accounts')
            ->where('id', $id)
            ->update([
                'status' => 'Inactive'
            ]);

        return redirect()
            ->route('admin.head.barangay_admin')
            ->with(
                'success',
                'Account deactivated.'
            );
    }

    /** $id = barangay_id (from appoint route) */
    public function appointBarangayAdmin($id)
    {
        $barangay = DB::table('barangays')->find($id);

        if (!$barangay) {
            return redirect()
                ->route('admin.head.barangay_admin')
                ->with(
                    'error',
                    'Barangay not found.'
                );
        }

        $currentAdmin = DB::table('barangay_admin_accounts')
            ->where('barangay_id', $id)
            ->where('role', 'barangay_admin')
            ->whereNull('archived_at')
            ->where('status', 'Active')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        $view = session('role') === 'system_admin'
            ? 'admin.system.barangay-officers.appoint'
            : 'admin.head.barangay_admin.appoint';

        return view($view, compact('barangay', 'currentAdmin'));
    }

    public function storeBarangayAdmin(Request $request, $id)
    {
        abort_if(!DB::table('barangays')->where('id', $id)->exists(), 404);

        $isSystemAdmin = session('role') === 'system_admin';
        $role = 'barangay_admin';
        $validated = $request->validate([
            'brgy_staff_name' => 'required|string|max:100',
            'username' => [
                'required',
                'string',
                'max:50',
                'unique:barangay_admin_accounts,username',
                'unique:admins,username',
            ],
            'password' => 'required|string|min:6|confirmed',
            'role' => 'prohibited',
            'email' => 'nullable|email|max:255|unique:barangay_admin_accounts,email',
            'phone' => 'nullable|string|max:50',
        ]);

        DB::transaction(function () use ($id, $validated) {
            DB::table('barangay_admin_accounts')
                ->where('barangay_id', $id)
                ->where('role', 'barangay_admin')
                ->whereNull('archived_at')
                ->update([
                    'status' => 'Inactive',
                    'archived_at' => now(),
                ]);

            DB::table('barangay_admin_accounts')->insert([
                'barangay_id' => $id,
                'username' => $validated['username'],
                'password' => Hash::make($validated['password']),
                'brgy_staff_name' => $validated['brgy_staff_name'],
                'role' => 'barangay_admin',
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'status' => 'Active',
                'created_at' => now(),
            ]);
        });

        $destination = $isSystemAdmin
            ? 'admin.system.barangay_officers'
            : 'admin.head.barangay_admin';

        return redirect()
            ->route($destination)
            ->with(
                'success',
                'A new Barangay Admin was appointed for ' .
                DB::table('barangays')->where('id', $id)->value('name') .
                '; only the previous Barangay Admin of this barangay was archived.'
            );
    }

    public function systemBarangayOfficers()
    {
        $barangays = DB::table('barangays')
            ->leftJoin('barangay_admin_accounts', function ($join) {
                $join->on('barangays.id', '=', 'barangay_admin_accounts.barangay_id')
                    ->whereNull('barangay_admin_accounts.archived_at')
                    ->where('barangay_admin_accounts.status', '=', 'Active')
                    ->where('barangay_admin_accounts.role', '=', 'barangay_admin');
            })
            ->select(
                'barangays.id',
                'barangays.name',
                'barangay_admin_accounts.id as account_id',
                'barangay_admin_accounts.brgy_staff_name',
                'barangay_admin_accounts.role',
                'barangay_admin_accounts.username'
            )
            ->orderBy('barangays.name')
            ->get();

        return view('admin.system.barangay-officers.index', [
            'barangays' => $barangays,
            'showArchived' => false,
        ]);
    }

    public function systemArchivedBarangayOfficers()
    {
        $admins = DB::table('barangay_admin_accounts')
            ->join('barangays', 'barangay_admin_accounts.barangay_id', '=', 'barangays.id')
            ->select(
                'barangay_admin_accounts.id',
                'barangay_admin_accounts.brgy_staff_name',
                'barangay_admin_accounts.username',
                'barangay_admin_accounts.email',
                'barangay_admin_accounts.phone',
                'barangay_admin_accounts.archived_at',
                'barangays.name as barangay'
            )
            ->whereNotNull('barangay_admin_accounts.archived_at')
            ->where('barangay_admin_accounts.role', 'barangay_admin')
            ->orderByDesc('barangay_admin_accounts.archived_at')
            ->paginate(20);

        return view('admin.system.barangay-officers.index', [
            'admins' => $admins,
            'showArchived' => true,
        ]);
    }

    // =========================================================
    // SERVICES
    // =========================================================

        public function servicesIndex(Request $request)
    {
        // Built-in services (config/osca_services.php) and the ones added here (osca_services).
        $services = collect(\App\Services\ServiceCatalog::all(true))->map(function ($s, $slug) {
            return (object) array_merge($s, ['slug' => $slug]);
        })->values();
        $documentKinds = \App\Services\RequirementDocuments::documentKinds();
        $servicesReady = \App\Services\ServiceCatalog::ready();

        $applicationCounts = $this->serviceOutcomeCounts();
        $serviceSummary = [
            'total' => $services->count(),
            'pending' => $applicationCounts['pending'],
            'completed' => $applicationCounts['completed'],
            'rejected' => $applicationCounts['rejected'],
            'applications' => $applicationCounts['total'],
        ];

        $applications = DB::table('service_applications')
            ->leftJoin(
                'seniors',
                'service_applications.senior_id',
                '=',
                'seniors.id'
            )
            ->leftJoin(
                'barangays',
                'seniors.barangay_id',
                '=',
                'barangays.id'
            )
            ->select(
                'service_applications.*',
                'service_applications.service_name',
                'seniors.first_name',
                'seniors.last_name',
                'barangays.name as barangay'
            )
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%' . trim((string) $request->input('search')) . '%';
                $query->where(function ($searchQuery) use ($term) {
                    $searchQuery->where('seniors.first_name', 'like', $term)
                        ->orWhere('seniors.last_name', 'like', $term);
                });
            })
            ->when($request->filled('service_name'), function ($query) use ($request) {
                $query->where('service_applications.service_name', $request->input('service_name'));
            })
            ->when($request->filled('barangay'), function ($query) use ($request) {
                $query->where('barangays.name', 'like', '%' . trim((string) $request->input('barangay')) . '%');
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('service_applications.step_status', $request->input('status'));
            })
            ->when(in_array($request->input('outcome'), self::SERVICE_OUTCOMES, true), function ($query) use ($request) {
                $this->applyServiceOutcomeFilter($query, $request->input('outcome'));
            })
            ->orderByDesc(
                'service_applications.created_at'
            )
            ->paginate(20)
            ->withQueryString();

        return view(
            'admin.head.services.index',
            compact('services', 'applications', 'serviceSummary', 'documentKinds', 'servicesReady')
        );
    }

    /**
     * The OSCA Head adds a service: its name, description and requirements. Each requirement is a row
     * of osca_service_requirements with the kind of saved document that satisfies it, so seniors who
     * already have it in their documents do not upload it again.
     */
    public function storeService(Request $request)
    {
        abort_unless(\App\Services\ServiceCatalog::ready(), 409, 'Run the services SQL first.');
        $kinds = \App\Services\RequirementDocuments::documentKinds();
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'office' => 'nullable|string|max:100',
            'category' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Services\ServiceCatalog::CATEGORIES))],
            'form' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'requirements' => 'required|array|min:1|max:20',
            'requirements.*.label' => 'required|string|max:255',
            'requirements.*.kind' => ['nullable', \Illuminate\Validation\Rule::in(array_merge(['auto', 'none'], $kinds))],
            'requirements.*.required' => 'nullable|boolean',
        ], [
            'requirements.required' => 'Add at least one requirement.',
            'requirements.*.label.required' => 'Write the name of each requirement, or remove the empty row.',
            'form.mimes' => 'The form must be a PDF, Word file or picture.',
            'form.max' => 'The form can be up to 10 MB.',
        ]);

        // Optional downloadable form; the senior can download it and upload it filled out.
        $formColumns = Schema::hasColumn('osca_services', 'form_path');
        $formPath = $formColumns && $request->hasFile('form')
            ? $request->file('form')->store(\App\Http\Controllers\ServiceFormController::FOLDER, \App\Http\Controllers\ServiceFormController::DISK)
            : null;

        $id = DB::transaction(function () use ($data, $formPath, $formColumns, $request) {
            $row = [
                'title' => trim($data['title']),
                'description' => $data['description'] ?? null,
                'office' => trim((string) ($data['office'] ?? '')) ?: 'OSCA Office',
                'status' => 'Active',
                'created_by' => session('admin_id'),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('osca_services', 'category')) {
                $row['category'] = $data['category'] ?? 'other';
            }
            if ($formColumns && $formPath) {
                $row['form_path'] = $formPath;
                $row['form_name'] = mb_substr($request->file('form')->getClientOriginalName(), 0, 150);
            }
            $id = DB::table('osca_services')->insertGetId($row);

            $seen = [];
            foreach (array_values($data['requirements']) as $order => $requirement) {
                $label = trim($requirement['label']);
                if (isset($seen[mb_strtolower($label)])) {
                    continue;
                }
                $seen[mb_strtolower($label)] = true;
                $choice = $requirement['kind'] ?? 'auto';
                // "Auto" reads the kind from the words (OSCA ID, birth certificate, ...); "none" is always uploaded.
                $kind = match ($choice) {
                    'none' => null,
                    'auto', null, '' => \App\Services\RequirementDocuments::guessKind($label),
                    default => $choice,
                };
                DB::table('osca_service_requirements')->insert([
                    'service_id' => $id,
                    'label' => $label,
                    'document_kind' => $kind,
                    'is_required' => (bool) ($requirement['required'] ?? false),
                    'sort_order' => $order,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $id;
        });
        \App\Services\ServiceCatalog::flush();

        app(AuditLogService::class)->log('service_created', 'osca_service', $id, trim($data['title']), 'Added a service with ' . count($data['requirements']) . ' requirement(s).');

        return redirect()->route('admin.head.services')->with('success', 'Service added. Seniors can now see it on their Services page.');
    }

    /** Opens or closes an added service for new applications. */
    public function updateServiceStatus(Request $request, $id)
    {
        abort_unless(\App\Services\ServiceCatalog::ready(), 409);
        $data = $request->validate(['status' => 'required|in:Active,Inactive']);
        $service = DB::table('osca_services')->where('id', $id)->first();
        abort_if(!$service, 404);

        DB::table('osca_services')->where('id', $id)->update(['status' => $data['status'], 'updated_at' => now()]);
        app(AuditLogService::class)->log('service_status_updated', 'osca_service', $id, $service->title, 'Status: ' . $data['status']);

        return back()->with('success', $data['status'] === 'Active'
            ? 'Service opened. Seniors can apply again.'
            : 'Service closed. Seniors can no longer apply; existing applications continue.');
    }

        public function serviceApplications(Request $request)
    {
        $query = DB::table('service_applications')
            ->join(
                'seniors',
                'service_applications.senior_id',
                '=',
                'seniors.id'
            )
            ->leftJoin(
                'barangays',
                'seniors.barangay_id',
                '=',
                'barangays.id'
            )
            ->select(
                'service_applications.id',
                'seniors.first_name',
                'seniors.last_name',
                'service_applications.service_name',
                'service_applications.requirement_file_path',
                'service_applications.requirement_file_name',
                'barangays.name as barangay',
                'service_applications.status',
                'service_applications.step_status',
                'service_applications.created_at'
            );

        if ($request->filled('service_name')) {
            $query->where('service_applications.service_name', $request->input('service_name'));
        }
        if ($request->filled('status')) {
            $query->where('service_applications.step_status', $request->input('status'));
        }

        if ($request->filled('barangay')) {
            $query->where(
                'barangays.name',
                'like',
                '%' . $request->barangay . '%'
            );
        }

        $applications = $query
            ->orderByDesc(
                'service_applications.created_at'
            )
            ->paginate(20)
            ->withQueryString();

        return view(
            'admin.head.services.applications',
            compact('applications')
        );
    }

    // =========================================================
    // EVENTS
    // =========================================================

    public function events(Request $request)
    {
        $filters = $request->validate([
            'date' => 'nullable|date',
            'title' => 'nullable|string|max:255',
            'target_audience' => 'nullable|string|max:255',
            'period' => 'nullable|in:incoming,today',
        ]);
        $showArchived = $request->boolean('archived');

        $query = DB::table('events')
            ->where('events.archived', $showArchived ? 1 : 0)
            ->selectRaw(
                'events.*, (
                    select count(*)
                    from event_barangays
                    where event_barangays.event_id = events.id
                ) as barangay_count'
            );

        if (!empty($filters['date'])) {
            $query->whereDate('date', $filters['date']);
        }

        if (!empty($filters['title'])) {
            $query->where(
                'title',
                'like',
                '%' . $filters['title'] . '%'
            );
        }

        if (!empty($filters['target_audience'])) {
            $query->where(
                'target_audience',
                'like',
                '%' . $filters['target_audience'] . '%'
            );
        }

        if (($filters['period'] ?? null) === 'incoming') {
            $query->whereDate('date', '>', today()->toDateString());
        } elseif (($filters['period'] ?? null) === 'today') {
            $query->whereDate('date', today()->toDateString());
        }

        $events = $query
            ->orderByRaw("CASE WHEN approval_status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('date')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'upcoming' => DB::table('events')
                ->where('archived', 0)
                ->where('approval_status', 'approved')
                ->whereDate('date', '>', today()->toDateString())
                ->count(),

            'today' => DB::table('events')
                ->where('archived', 0)
                ->where('approval_status', 'approved')
                ->whereDate('date', today()->toDateString())
                ->count(),

            'archived' => DB::table('events')
                ->where('archived', 1)
                ->count(),
        ];

        return view(
            'admin.head.events.index',
            compact('events', 'stats', 'showArchived', 'filters')
        );
    }

    public function createEvent()
    {
        $barangays = DB::table('barangays')
            ->orderBy('name')
            ->get();

        return view(
            'admin.head.events.create',
            compact('barangays')
        );
    }

    public function storeEvent(Request $request)
    {
        $eventCategories = array_keys(config('portal_content.event_categories'));
        $request->validate([
            'title'             => 'required|string|max:255',
            'category'          => 'required|in:' . implode(',', $eventCategories),
            'date'              => 'required|date|after_or_equal:tomorrow',
            'description'       => 'nullable|string',
            'target_audience'   => 'required|array|min:1',
            'target_audience.*' => 'string|in:Officers,Seniors,Panglahatan',
            'barangay_ids'      => 'nullable|array',
            'barangay_ids.*'    => 'integer|exists:barangays,id',
        ]);

        $eventId = DB::table('events')->insertGetId([
            'title'           => $request->title,
            'category'        => $request->category,
            'date'            => $request->date,
            'description'     => $request->description,
            'target_audience' => implode(
                ',',
                $request->target_audience
            ),
            'created_at'      => now(),
            'updated_at'      => now(),
            'approval_status' => 'approved',
            'reviewed_by'     => session('admin_id'),
            'reviewed_at'     => now(),
        ]);

        $this->syncEventBarangays(
            $eventId,
            $request->input('barangay_ids', [])
        );

        if (in_array('Seniors', $request->target_audience, true)
            || in_array('Panglahatan', $request->target_audience, true)) {
            $eventSeniors = Senior::where('status', 'Approved')
                ->where('active', 1)
                ->where('is_deceased', 0)
                ->when($request->filled('barangay_ids'), fn ($query) => $query->whereIn('barangay_id', $request->barangay_ids))
                ->get();

            app(SeniorEmailNotificationService::class)->sendToSeniors(
                $eventSeniors,
                'Bagong Event',
                'May bagong event na maaaring para sa iyo.',
                [
                    'Event' => $request->title,
                    'Petsa' => $request->date,
                    'Detalye' => $request->description ?: 'Tingnan ang portal para sa karagdagang detalye.',
                ]
            );
        }

        return redirect()
            ->route('admin.head.events')
            ->with('success', 'Event created.');
    }

    public function editEvent($id)
    {
        $event = DB::table('events')->find($id);
        abort_if(!$event, 404);

        $barangays = DB::table('barangays')
            ->orderBy('name')
            ->get();

        $assignedIds = DB::table('event_barangays')
            ->where('event_id', $id)
            ->pluck('barangay_id')
            ->toArray();

        return view(
            'admin.head.events.edit',
            compact(
                'event',
                'barangays',
                'assignedIds'
            )
        );
    }

    public function updateEvent(Request $request, $id)
    {
        $eventCategories = array_keys(config('portal_content.event_categories'));
        $request->validate([
            'title'             => 'required|string|max:255',
            'category'          => 'required|in:' . implode(',', $eventCategories),
            'date'              => 'required|date',
            'description'       => 'nullable|string',
            'target_audience'   => 'required|array|min:1',
            'target_audience.*' => 'string|in:Officers,Seniors,Panglahatan',
            'barangay_ids'      => 'nullable|array',
            'barangay_ids.*'    => 'integer|exists:barangays,id',
        ]);

        DB::table('events')
            ->where('id', $id)
            ->update([
                'title'           => $request->title,
                'category'        => $request->category,
                'date'            => $request->date,
                'description'     => $request->description,
                'target_audience' => implode(
                    ',',
                    $request->target_audience
                ),
                'federation_forwarded_by' => null,
                'federation_forwarded_at' => null,
                'updated_at'      => now(),
            ]);

        $this->syncEventBarangays(
            $id,
            $request->input('barangay_ids', [])
        );

        return redirect()
            ->route('admin.head.events')
            ->with('success', 'Event updated.');
    }

    public function deleteEvent($id)
    {
        DB::table('event_participants')
            ->where('event_id', $id)
            ->delete();

        DB::table('event_barangays')
            ->where('event_id', $id)
            ->delete();

        DB::table('events')
            ->where('id', $id)
            ->delete();

        return redirect()
            ->route('admin.head.events')
            ->with('success', 'Event deleted.');
    }

    public function viewParticipants($id)
    {
        $event = DB::table('events')->find($id);

        $participants = DB::table('event_participants')
            ->join(
                'seniors',
                'event_participants.senior_id',
                '=',
                'seniors.id'
            )
            ->leftJoin(
                'barangays',
                'seniors.barangay_id',
                '=',
                'barangays.id'
            )
            ->where(
                'event_participants.event_id',
                $id
            )
            ->select(
                'event_participants.*',
                'seniors.first_name',
                'seniors.last_name',
                'barangays.name as barangay'
            )
            ->orderBy('seniors.last_name')
            ->get();

        return view(
            'admin.head.events.participants',
            compact('event', 'participants')
        );
    }

    /**
     * Sync barangay coverage for an event and
     * auto-register Approved seniors from those barangays.
     */
    private function syncEventBarangays(
        $eventId,
        array $barangayIds
    ) {
        DB::table('event_barangays')
            ->where('event_id', $eventId)
            ->delete();

        foreach ($barangayIds as $barangayId) {
            DB::table('event_barangays')->insert([
                'event_id'    => $eventId,
                'barangay_id' => $barangayId,
                'created_at'  => now(),
            ]);
        }

        if (!empty($barangayIds)) {
            $seniorIds = DB::table('seniors')
                ->whereIn(
                    'barangay_id',
                    $barangayIds
                )
                ->where(
                    'status',
                    'Approved'
                )
                ->where('active', 1)
                ->where('is_deceased', 0)
                ->pluck('id');

            foreach ($seniorIds as $seniorId) {
                DB::table('event_participants')
                    ->insertOrIgnore([
                        'event_id' => $eventId,
                        'senior_id' => $seniorId,
                        'status' => 'Registered',
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]);
            }
        }
    }

    // =========================================================
    // ALLOWANCES
    // =========================================================

    public function allowances(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'barangay' => 'nullable|string|max:255',
            'claim_status' => 'nullable|in:eligible,claimed',
        ]);
        $showArchived = $request->boolean('archived');

        $query = DB::table('allowance_releases')
            ->leftJoin(
                'barangays',
                'allowance_releases.barangay_id',
                '=',
                'barangays.id'
            )
            ->select(
                'allowance_releases.*',
                'barangays.name as barangay_name'
            )
            ->where(
                'allowance_releases.archived',
                $showArchived ? 1 : 0
            );

        if (!empty($filters['search'])) {
            $query->where(
                'allowance_releases.title',
                'like',
                '%' . $filters['search'] . '%'
            );
        }

        if (!empty($filters['barangay'])) {
            $query->where(
                'barangays.name',
                $filters['barangay']
            );
        }

        if (($filters['claim_status'] ?? null) === 'eligible') {
            $query->whereExists(function ($subquery) {
                $subquery->selectRaw('1')
                    ->from('allowances')
                    ->whereColumn('allowances.allowance_release_id', 'allowance_releases.id');
            });
        } elseif (($filters['claim_status'] ?? null) === 'claimed') {
            $query->whereExists(function ($subquery) {
                $subquery->selectRaw('1')
                    ->from('allowances')
                    ->whereColumn('allowances.allowance_release_id', 'allowance_releases.id')
                    ->where('allowances.status', 'Claimed');
            });
        }

        $releases = $query
            ->orderByDesc(
                'allowance_releases.date_released'
            )
            ->paginate(15)
            ->withQueryString();

        $counts = DB::table('allowances')
            ->select(
                'allowance_release_id',
                DB::raw('COUNT(*) as eligible_count'),
                DB::raw(
                    "SUM(CASE WHEN status = 'Claimed' THEN 1 ELSE 0 END) as claimed_count"
                )
            )
            ->groupBy('allowance_release_id')
            ->get()
            ->keyBy('allowance_release_id');

        $barangays = DB::table('barangays')
            ->orderBy('name')
            ->get();

        $stats = [
            'total_releases' => DB::table('allowance_releases')
                ->where('archived', 0)
                ->count(),

            'total_eligible' => DB::table('allowances')
                ->count(),

            'total_claimed' => DB::table('allowances')
                ->where('status', 'Claimed')
                ->count(),

            'archived' => DB::table('allowance_releases')
                ->where('archived', 1)
                ->count(),
        ];

        return view(
            'admin.head.allowances.index',
            compact(
                'releases',
                'counts',
                'barangays',
                'stats',
                'showArchived'
            )
        );
    }

    public function viewAllowanceRelease(
        Request $request,
        $id
    ) {
        $release = DB::table('allowance_releases')
            ->leftJoin(
                'barangays',
                'allowance_releases.barangay_id',
                '=',
                'barangays.id'
            )
            ->select(
                'allowance_releases.*',
                'barangays.name as barangay_name'
            )
            ->where(
                'allowance_releases.id',
                $id
            )
            ->first();

        abort_if(!$release, 404);

        $query = DB::table('allowances')
            ->join(
                'seniors',
                'allowances.senior_id',
                '=',
                'seniors.id'
            )
            ->leftJoin(
                'barangays',
                'seniors.barangay_id',
                '=',
                'barangays.id'
            )
            ->select(
                'allowances.*',
                'seniors.first_name',
                'seniors.last_name',
                'seniors.age',
                'seniors.osca_id_no',
                'barangays.name as barangay'
            )
            ->where(
                'allowances.allowance_release_id',
                $id
            );

        if ($request->filled('status')) {
            $query->where(
                'allowances.status',
                $request->status
            );
        }

        if ($request->filled('search')) {
            $s = $request->search;

            $query->where(function ($q) use ($s) {
                $q->where(
                    'seniors.first_name',
                    'like',
                    "%{$s}%"
                )
                ->orWhere(
                    'seniors.last_name',
                    'like',
                    "%{$s}%"
                );
            });
        }

        $beneficiaries = $query
            ->orderByRaw('CASE WHEN allowances.priority_rank IS NULL THEN 1 ELSE 0 END')
            ->orderBy('allowances.priority_rank')
            ->orderBy('seniors.last_name')
            ->paginate(30)
            ->withQueryString();

        $eligibleCount = DB::table('allowances')
            ->where(
                'allowance_release_id',
                $id
            )
            ->count();

        $claimedCount = DB::table('allowances')
            ->where(
                'allowance_release_id',
                $id
            )
            ->where(
                'status',
                'Claimed'
            )
            ->count();

        $selectionAudit = DB::table('beneficiary_selection_audits')
            ->where('allowance_release_id', $id)
            ->latest('created_at')
            ->first();
        if ($selectionAudit) {
            $selectionAudit->selection_snapshot = json_decode($selectionAudit->selection_snapshot, true) ?: [];
        }
        $claimedAmount = DB::table('allowances')
            ->where('allowance_release_id', $id)
            ->where('status', 'Claimed')
            ->sum('amount');
        $allocatedAmount = DB::table('allowances')
            ->where('allowance_release_id', $id)
            ->sum('amount');
        $recipientDistribution = DB::table('allowances')
            ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('allowances.allowance_release_id', $id)
            ->selectRaw("COALESCE(barangays.name, 'Unassigned') as barangay_name, COUNT(*) as recipient_count, SUM(allowances.amount) as allocated_amount")
            ->groupBy('barangays.name')
            ->orderBy('barangay_name')
            ->get();

        return view(
            'admin.head.allowances.view_release',
            compact(
                'release',
                'beneficiaries',
                'eligibleCount',
                'claimedCount',
                'selectionAudit',
                'claimedAmount',
                'allocatedAmount',
                'recipientDistribution'
            )
        );
    }

    public function endAllowanceRelease($id)
    {
        DB::transaction(function () use ($id) {
            $release = DB::table('allowance_releases')
                ->where('id', $id)
                ->where('archived', 0)
                ->where('approval_status', 'approved')
                ->lockForUpdate()
                ->first();

            abort_if(!$release, 404, 'Allowance release not found or already ended.');
            abort_if(!$release->date_released || $release->date_released > today()->toDateString(), 409, 'A release cannot be closed before its release date.');
            abort_if(
                ActivitySummary::where('activity_type', 'allowance')->where('activity_id', $id)->exists(),
                409,
                'A final summary already exists for this release.'
            );

            $allowances = DB::table('allowances')
                ->where('allowance_release_id', $id)
                ->lockForUpdate()
                ->get();
            $unclaimedCount = $allowances->where('status', 'Not Yet Claimed')->count();
            $summary = [
                'total_beneficiaries' => $allowances->count(),
                'claimed' => $allowances->where('status', 'Claimed')->count(),
                'unclaimed' => $unclaimedCount,
                'no_show' => $release->release_type === 'pension' ? $unclaimedCount : 0,
                'total_amount' => (float) $allowances->sum(fn ($allowance) => (float) ($allowance->amount ?? 0)),
            ];

            if ($release->release_type === 'pension') {
                DB::table('allowances')
                    ->where('allowance_release_id', $id)
                    ->where('status', 'Not Yet Claimed')
                    ->update([
                        'status' => 'No Show',
                        'updated_at' => now(),
                    ]);
            }

            $updated = DB::table('allowance_releases')
                ->where('id', $id)
                ->where('archived', 0)
                ->update([
                    'archived' => 1,
                    'updated_at' => now(),
                ]);
            abort_if(!$updated, 409, 'This release was already closed.');

            ActivitySummary::create([
                'activity_type' => 'allowance',
                'activity_id' => $id,
                'title' => $release->title,
                'activity_date' => $release->date_released,
                'summary' => $summary,
                'ended_at' => now(),
                'ended_by' => session('admin_id'),
            ]);

            app(AuditLogService::class)->log(
                'allowance_release_closed',
                'allowance_release',
                $id,
                $release->title,
                'Allowance release closed by OSCA Head.'
            );
        });

        return redirect()
            ->route('admin.head.allowances')
            ->with('success', 'Allowance release closed and its final summary recorded.');
    }

    public function scheduleSocialPensionRelease(
        Request $request,
        int $id,
        SocialPensionRosterService $pensionRoster,
        AllowanceBudgetAllocator $allocator
    )
    {
        // The payout date comes from the MSWDO (LGU-funded) or the MSWDO and LGU together (DSWD).
        $payoutReady = \App\Services\PensionPayoutSchedule::ready();
        $validated = $request->validate([
            'date_released' => $payoutReady ? 'nullable' : 'required|date|after:today',
            'head_reviewed' => 'required|accepted',
        ], ['date_released.after' => 'The payout date must be tomorrow or later.']);
        if ($payoutReady) {
            $batchForDate = DB::table('social_pension_roster_imports')->where('id', $id)->first();
            $agreedDate = $batchForDate ? \App\Services\PensionPayoutSchedule::agreedDate($batchForDate) : null;
            if (!$agreedDate) {
                return back()->withErrors(['roster' => 'There is no payout date yet, or it has passed. The MSWDO (LGU-funded) or the MSWDO and the LGU (DSWD) must set a date that is tomorrow or later.']);
            }
            $validated['date_released'] = $agreedDate;
        }

        try {
            $releaseId = DB::transaction(function () use ($id, $validated, $pensionRoster, $allocator) {
                $batch = DB::table('social_pension_roster_imports')
                    ->where('id', $id)
                    ->where('status', 'submitted')
                    ->lockForUpdate()
                    ->first();
                abort_if(!$batch, 404, 'Only an LGU-submitted roster can be scheduled.');
                abort_if(!$batch->created_by || !DB::table('admins')
                    ->where('id', $batch->created_by)
                    ->where('role', 'lgu_admin')
                    ->where('active', 1)
                    ->exists(), 403, 'The submitting LGU account is no longer authorized.');
                abort_if(DB::table('allowance_releases')
                    ->where('social_pension_roster_import_id', $id)
                    ->exists(), 409, 'This roster already has a pension release.');

                $recipients = DB::table('social_pension_roster_entries')
                    ->join('seniors', 'seniors.id', '=', 'social_pension_roster_entries.senior_id')
                    ->where('social_pension_roster_entries.import_id', $id)
                    ->where('social_pension_roster_entries.status', 'matched')
                    ->where('seniors.status', 'Approved')
                    ->where('seniors.active', 1)
                    ->where('seniors.is_deceased', 0)
                    ->orderBy('seniors.last_name')
                    ->orderBy('seniors.first_name')
                    ->select('seniors.id', 'seniors.first_name', 'seniors.last_name', 'seniors.email')
                    ->lockForUpdate()
                    ->get();
                $entryCount = DB::table('social_pension_roster_entries')
                    ->where('import_id', $id)
                    ->where('status', 'matched')
                    ->count();
                abort_if(
                    $entryCount === 0
                        || $entryCount !== (int) $batch->row_count
                        || $recipients->count() !== $entryCount
                        || !$batch->release_title
                        || !$batch->funding_level
                        || !$batch->total_budget
                        || !$batch->social_pension_monthly_amount
                        || !$batch->social_pension_coverage_months,
                    409,
                    'The submitted roster or its LGU release details are incomplete or no longer eligible.'
                );

                $allocation = $allocator->fixedMonthlyStipend(
                    $batch->total_budget,
                    $batch->social_pension_monthly_amount,
                    (int) $batch->social_pension_coverage_months,
                    $entryCount
                );
                abort_unless($pensionRoster->activate($id), 409, 'The submitted roster could not be activated.');

                $releaseId = DB::table('allowance_releases')->insertGetId([
                    'social_pension_roster_import_id' => $id,
                    'title' => $batch->release_title,
                    'remarks' => null,
                    'date_released' => $validated['date_released'],
                    'barangay_id' => null,
                    'created_by' => session('admin_id'),
                    'archived' => 0,
                    'release_type' => 'pension',
                    'funding_level' => $batch->funding_level,
                    'funding_agency' => $batch->funding_agency,
                    'program_key' => null,
                    'total_budget' => $batch->total_budget,
                    'beneficiary_slots' => $entryCount,
                    'equal_amount' => $allocation['amount'],
                    'social_pension_monthly_amount' => $batch->social_pension_monthly_amount,
                    'social_pension_coverage_months' => $batch->social_pension_coverage_months,
                    'approval_status' => 'approved',
                    'approved_by' => session('admin_id'),
                    'approved_at' => now(),
                    'selection_override_reason' => null,
                    'ruleset_version' => 'official-lgu-roster-v1',
                    'ruleset_hash' => hash('sha256', json_encode(
                        $recipients->pluck('id')->map(fn ($seniorId) => (int) $seniorId)->sort()->values()->all(),
                        JSON_THROW_ON_ERROR
                    )),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($recipients as $recipient) {
                    DB::table('allowances')->insert([
                        'allowance_release_id' => $releaseId,
                        'senior_id' => $recipient->id,
                        'date_released' => $validated['date_released'],
                        'assistance_type' => 'Social Pension',
                        'amount' => $allocation['amount'],
                        'status' => 'Not Yet Claimed',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('beneficiary_selection_audits')->insert([
                    'allowance_release_id' => $releaseId,
                    'actor_id' => session('admin_id'),
                    'action' => 'pension_release_approved',
                    'reason' => 'OSCA Head scheduled a release from the submitted LGU roster.',
                    'selection_snapshot' => json_encode([
                        'roster_import_id' => $id,
                        'social_pension_monthly_amount' => (float) $batch->social_pension_monthly_amount,
                        'social_pension_coverage_months' => (int) $batch->social_pension_coverage_months,
                        'selected' => $recipients->map(fn ($recipient) => ['senior_id' => (int) $recipient->id])->values()->all(),
                    ], JSON_THROW_ON_ERROR),
                    'ruleset_version' => 'official-lgu-roster-v1',
                    'ruleset_hash' => hash('sha256', json_encode(
                        $recipients->pluck('id')->map(fn ($seniorId) => (int) $seniorId)->sort()->values()->all(),
                        JSON_THROW_ON_ERROR
                    )),
                    'created_at' => now(),
                ]);

                return $releaseId;
            });
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors(['roster' => $exception->getMessage()]);
        }

        \App\Models\Notification::notifyAdminsForRole(
            'federation_president',
            'pension_release_ready',
            'Social Pension release ready for distribution',
            'The OSCA Head scheduled a pension release from the submitted LGU roster. Review and distribute the barangay lists.',
            route('admin.federation.pension_releases')
        );
        // The Treasurer's Office holds the payroll and the funds.
        \App\Models\Notification::notifyAdminsForRole(
            'treasurer',
            'pension_release_ready',
            'Pension payroll ready',
            'A pension release is scheduled on ' . \Carbon\Carbon::parse($validated['date_released'])->format('F d, Y') . '. Print the payroll and prepare the funds.',
            \Illuminate\Support\Facades\Route::has('admin.treasurer.index') ? route('admin.treasurer.index') : null
        );
        $release = DB::table('allowance_releases')->where('id', $releaseId)->first();
        $recipients = DB::table('allowances')
            ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->where('allowances.allowance_release_id', $releaseId)
            ->get();
        $emailReport = app(SeniorEmailNotificationService::class)->sendToSeniorsWithReport(
            $recipients,
            'Social Pension Release',
            'May nakalaang Social Pension release para sa iyo.',
            [
                'Release' => $release->title,
                'Halaga bawat senior' => '₱' . number_format((float) $release->equal_amount, 2),
                'Buwanang stipend' => '₱' . number_format((float) $release->social_pension_monthly_amount, 2),
                'Saklaw na buwan' => (string) $release->social_pension_coverage_months,
                'Petsa ng release' => $release->date_released,
                'Funding source' => config('portal_content.allowance_funding_levels.' . $release->funding_level)
                    . ($release->funding_agency ? ' — ' . $release->funding_agency : ''),
            ]
        );

        return redirect()
            ->route('admin.head.allowances.view', $releaseId)
            ->with(
                'success',
                'The LGU-submitted pension roster was scheduled. Federation can now distribute the Barangay lists. '
                . sprintf('Email sent to %d of %d senior(s).', $emailReport['email_sent'], $emailReport['recipients'])
            );
    }

    public function returnSocialPensionRoster(Request $request, int $id, SocialPensionRosterService $pensionRoster)
    {
        $validated = $request->validate([
            'review_note' => 'required|string|max:1000',
        ]);

        $batch = DB::table('social_pension_roster_imports')
            ->where('id', $id)
            ->where('status', 'submitted')
            ->first();
        abort_if(!$batch, 404);

        DB::transaction(function () use ($id, $validated, $pensionRoster, $batch) {
            abort_unless($pensionRoster->returnBatch($id, $validated['review_note'], (int) session('admin_id')), 409);
            app(AuditLogService::class)->log(
                'social_pension_roster_returned',
                'social_pension_roster_import',
                $id,
                $batch->file_name,
                'OSCA Head returned the submitted LGU roster for correction.'
            );
        });

        \App\Models\Notification::notifyAdminsForRole(
            'lgu_admin',
            'pension_roster_returned',
            'Pension roster returned for correction',
            "OSCA Head returned the roster \"{$batch->file_name}\". Note: {$validated['review_note']}",
            route('admin.lgu.rosters', ['import_id' => $id])
        );

        return redirect()
            ->route('admin.head.allowances.create', ['roster_import_id' => $id])
            ->with('success', 'Roster returned to the LGU account for correction.');
    }

    public function createAllowance(Request $request, SocialPensionRosterService $pensionRoster)
    {
        $eligibleSeniors = app(BeneficiaryPrioritizationService::class)->aidCandidates();
        $eligibleCount = $eligibleSeniors->count();
        $roster = $pensionRoster->activeRoster();
        $pendingRosterImports = DB::table('social_pension_roster_imports')
            ->where('status', 'submitted')
            ->orderBy('submitted_at')
            ->get();
        $socialPensionCandidates = $roster['seniors'];
        $socialPensionEligibleCount = $socialPensionCandidates->count();
        $socialPensionBarangayCounts = $roster['barangayCounts'];
        $socialPensionRosterBatch = $roster['batch'];
        $rosterPreview = $request->filled('roster_import_id')
            ? $pensionRoster->previewBatch((int) $request->input('roster_import_id'))
            : null;
        if ($rosterPreview && $rosterPreview->status !== 'submitted') {
            abort(404);
        }

        return view(
            'admin.head.allowances.create',
            compact(
                'eligibleSeniors',
                'eligibleCount',
                'socialPensionCandidates',
                'socialPensionEligibleCount',
                'socialPensionBarangayCounts',
                'socialPensionRosterBatch',
                'rosterPreview',
                'pendingRosterImports',
            )
        );
    }

    public function storeAllowance(
        Request $request,
        AllowanceBudgetAllocator $allocator,
        SocialPensionRosterService $pensionRoster
    )
    {
        abort_if(
            $request->input('release_type') === 'pension',
            403,
            'Pension releases must be created from an LGU-submitted roster.'
        );

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'release_type' => 'required|in:aid',
            'funding_level' => 'required|in:' . implode(',', array_keys(config('portal_content.allowance_funding_levels'))),
            'funding_agency' => 'required_if:funding_level,government_agency|nullable|string|max:150',
            'total_budget' => 'required|numeric|min:0.01|max:9999999999.99',
            'social_pension_monthly_amount' => [
                'required_if:release_type,pension',
                'nullable',
                'numeric',
                'min:' . config('social_pension.minimum_monthly_stipend'),
                'max:999999.99',
            ],
            'social_pension_coverage_months' => 'required_if:release_type,pension|nullable|integer|min:1|max:12',
            'selection_reviewed' => 'required|accepted',
            'selection_mode' => 'nullable|in:' . implode(',', BeneficiaryPrioritizationService::AID_MODES),
            'slot_limit' => 'required_if:selection_mode,limited|nullable|integer|min:1|max:100000',
            'date_released' => 'required|date|after_or_equal:tomorrow',
            'remarks' => 'nullable|string|max:5000',
        ]);

        $releaseType = $validated['release_type'];
        $barangayId = null;
        $selectionMode = $validated['selection_mode'] ?? 'all';
        $allEligible = $releaseType === 'pension'
            ? $pensionRoster->eligibleSeniors()
            : app(BeneficiaryPrioritizationService::class)
                ->selectAidRecipients($selectionMode, isset($validated['slot_limit']) ? (int) $validated['slot_limit'] : null);

        if ($allEligible->isEmpty()) {
            return back()->withErrors([
                'release_type' => $releaseType === 'pension'
                    ? 'The active LGU Social Pension roster has no recipients. Import and confirm the roster first.'
                    : ($selectionMode === 'ip_only'
                        ? 'No verified IP seniors yet. Ask the Barangay to verify IP status first.'
                        : 'There are no active, approved seniors in the current records.'),
            ])->withInput();
        }

        $slotCount = $allEligible->count();
        $selected = $allEligible->map(fn ($senior) => (object) ['id' => (int) $senior->id]);

        try {
            $allocation = $releaseType === 'pension'
                ? $allocator->fixedMonthlyStipend(
                    $validated['total_budget'],
                    $validated['social_pension_monthly_amount'],
                    (int) $validated['social_pension_coverage_months'],
                    $slotCount
                )
                : $allocator->split($validated['total_budget'], $slotCount);
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors([
                'total_budget' => $exception->getMessage(),
            ])->withInput();
        }

        if ((float) $allocation['amount'] < 0.01) {
            return back()->withErrors([
                'total_budget' => 'The budget is not enough to give at least ₱0.01 per beneficiary.',
            ])->withInput();
        }

        $assistanceType = $releaseType === 'pension'
            ? 'Social Pension'
            : 'Allowance';
        $auditVersion = $selectionMode === 'all' ? 'automatic-all-eligible-v1' : 'priority-' . $selectionMode . '-v1';
        $auditHash = hash('sha256', json_encode(
            $selected->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all(),
            JSON_THROW_ON_ERROR
        ));

        $releaseId = DB::transaction(function () use (
            $validated,
            $releaseType,
            $barangayId,
            $slotCount,
            $selected,
            $allocation,
            $assistanceType,
            $pensionRoster,
            $auditVersion,
            $auditHash,
            $selectionMode
        ) {
            $selectedIds = $selected->pluck('id')->all();
            if ($releaseType === 'pension') {
                $currentEligibleIds = $pensionRoster
                    ->eligibleSeniors($barangayId, true)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->sort()
                    ->values()
                    ->all();
                $selectedIds = collect($selectedIds)->map(fn ($id) => (int) $id)->sort()->values()->all();

                if ($currentEligibleIds !== $selectedIds) {
                    return null;
                }
            } else {
                $currentEligibleIds = DB::table('seniors')
                    ->where('status', 'Approved')
                    ->where('active', 1)
                    ->where('is_deceased', 0)
                    ->lockForUpdate()
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->sort()
                    ->values()
                    ->all();
                $selectedIds = collect($selectedIds)->map(fn ($id) => (int) $id)->sort()->values()->all();

                // Limited releases pick some of the eligible seniors; "all" must still match everyone.
                $changed = $selectionMode === 'all'
                    ? $currentEligibleIds !== $selectedIds
                    : array_diff($selectedIds, $currentEligibleIds) !== [];
                if ($changed) {
                    return null;
                }
            }

            $releaseId = DB::table('allowance_releases')->insertGetId([
                ...(Schema::hasColumn('allowance_releases', 'selection_mode') ? ['selection_mode' => $selectionMode] : []),
                'title' => $validated['title'],
                'remarks' => $validated['remarks'] ?? null,
                'date_released' => $validated['date_released'],
                'barangay_id' => $barangayId,
                'created_by' => session('admin_id'),
                'archived' => 0,
                'release_type' => $releaseType,
                'funding_level' => $validated['funding_level'],
                'funding_agency' => $validated['funding_level'] === 'government_agency'
                    ? $validated['funding_agency']
                    : null,
                'program_key' => null,
                'total_budget' => $validated['total_budget'],
                'beneficiary_slots' => $slotCount,
                'equal_amount' => $allocation['amount'],
                'social_pension_monthly_amount' => $releaseType === 'pension'
                    ? $validated['social_pension_monthly_amount']
                    : null,
                'social_pension_coverage_months' => $releaseType === 'pension'
                    ? $validated['social_pension_coverage_months']
                    : null,
                'approval_status' => 'approved',
                'approved_by' => session('admin_id'),
                'approved_at' => now(),
                'selection_override_reason' => null,
                'ruleset_version' => null,
                'ruleset_hash' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($selected as $index => $senior) {
                DB::table('allowances')->insert([
                    'allowance_release_id' => $releaseId,
                    'senior_id' => $senior->id,
                    'date_released' => $validated['date_released'],
                    'assistance_type' => $assistanceType,
                    'amount' => $allocation['amount'],
                    'remarks' => $validated['remarks'] ?? null,
                    'status' => 'Not Yet Claimed',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('beneficiary_selection_audits')->insert([
                'allowance_release_id' => $releaseId,
                'actor_id' => session('admin_id'),
                'action' => $releaseType === 'pension'
                    ? 'pension_release_approved'
                    : 'allowance_release_approved',
                'reason' => $releaseType === 'pension'
                    ? 'OSCA Head reviewed and approved the pension release.'
                    : match ($selectionMode) {
                        'limited' => 'Limited slots: recipients were picked by priority (verified IP first, then oldest).',
                        'ip_only' => 'Verified IP seniors only.',
                        default => 'All active, approved, living seniors were automatically included in the allowance release.',
                    },
                'selection_snapshot' => json_encode([
                    'release_type' => $releaseType,
                    'selection_mode' => $selectionMode,
                    'social_pension_monthly_amount' => $releaseType === 'pension'
                        ? $validated['social_pension_monthly_amount']
                        : null,
                    'social_pension_coverage_months' => $releaseType === 'pension'
                        ? $validated['social_pension_coverage_months']
                        : null,
                    'selected' => $selected->map(fn ($senior) => [
                        'senior_id' => $senior->id,
                    ])->values()->all(),
                ]),
                'ruleset_version' => $auditVersion,
                'ruleset_hash' => $auditHash,
                'created_at' => now(),
            ]);

            return $releaseId;
        });

        if (!$releaseId) {
            return back()->withErrors([
                'release_type' => $releaseType === 'pension'
                    ? 'The verified Social Pension eligibility list changed while the release was being made. Refresh and try again.'
                    : 'The eligible senior list changed while the release was being made. Refresh and try again.',
            ])->withInput();
        }

        $recipientIds = $selected->pluck('id');
        $recipients = DB::table('seniors')->whereIn('id', $recipientIds)->get();
        $emailReport = app(SeniorEmailNotificationService::class)->sendToSeniorsWithReport(
            $recipients,
            'Allowance Release',
            'May allowance release na nakalaan para sa iyo.',
            [
                'Allowance' => $validated['title'],
                'Uri' => $assistanceType,
                'Funding source' => config('portal_content.allowance_funding_levels.' . $validated['funding_level'])
                    . ($validated['funding_level'] === 'government_agency' ? ' — ' . $validated['funding_agency'] : ''),
                'Halaga bawat senior' => '₱' . number_format((float) $allocation['amount'], 2),
                ...($releaseType === 'pension' ? [
                    'Buwanang stipend' => '₱' . number_format((float) $validated['social_pension_monthly_amount'], 2),
                    'Saklaw na buwan' => (string) $validated['social_pension_coverage_months'],
                ] : []),
                'Petsa ng release' => $validated['date_released'],
                'Detalye' => ($validated['remarks'] ?? null) ?: 'Makipag-ugnayan sa OSCA office para sa karagdagang detalye.',
            ]
        );

        if (\Illuminate\Support\Facades\Schema::hasTable('notifications')) {
            $adminRoles = DB::table('admins')
                ->where('active', 1)
                ->where('role', '!=', 'lgu_admin')
                ->distinct()
                ->pluck('role')
                ->push('barangay_admin')
                ->filter()
                ->unique()
                ->values();
            $adminMessage = "{$validated['title']} ({$assistanceType}) was released for {$slotCount} senior(s). Amount per senior: ₱"
                . number_format((float) $allocation['amount'], 2)
                . '.';

            foreach ($adminRoles as $adminRole) {
                $notificationLink = match ($adminRole) {
                    'barangay_admin' => route('barangay.allowances'),
                    'staff' => route('staff.allowances'),
                    'head_admin' => route('admin.head.allowances.view', $releaseId),
                    'federation_president' => route('admin.federation.pension_releases'),
                    default => null,
                };
                \App\Models\Notification::notifyAdminsForRole(
                    $adminRole,
                    'allowance_release',
                    'Bagong pension / allowance release',
                    $adminMessage,
                    $notificationLink
                );
            }
        }

        $remainder = (float) $allocation['unallocated_remainder'];
        $successMessage = sprintf(
            'Release created for %d approved senior(s). Equal amount: ₱%s each.',
            $slotCount,
            number_format((float) $allocation['amount'], 2)
        );
        if ($remainder > 0) {
            $successMessage .= ' Not distributed and kept in the budget: ₱' . number_format($remainder, 2) . '.';
        }
        $successMessage .= sprintf(
            ' Email sent to %d of %d senior(s).',
            $emailReport['email_sent'],
            $emailReport['recipients']
        );
        if ($emailReport['email_failed'] > 0) {
            $successMessage .= sprintf(
                ' %d email(s) failed; see the application log.',
                $emailReport['email_failed']
            );
        }
        $missingEmails = $emailReport['recipients'] - $emailReport['email_sent'] - $emailReport['email_failed'];
        if ($missingEmails > 0) {
            $successMessage .= sprintf(
                ' %d senior(s) have no valid email address.',
                $missingEmails
            );
        }

        return redirect()
            ->route('admin.head.allowances')
            ->with('success', $successMessage);
    }

    public function printAllowance($id)
    {
        $allowance = DB::table('allowances')
            ->join(
                'seniors',
                'allowances.senior_id',
                '=',
                'seniors.id'
            )
            ->join(
                'barangays',
                'seniors.barangay_id',
                '=',
                'barangays.id'
            )
            ->select(
                'allowances.*',
                'seniors.first_name',
                'seniors.last_name',
                'barangays.name as barangay'
            )
            ->where(
                'allowances.id',
                $id
            )
            ->first();

        return view(
            'admin.head.allowances.print',
            compact('allowance')
        );
    }

    public function printAllowanceRelease($id)
    {
        $release = DB::table('allowance_releases')
            ->leftJoin('barangays', 'allowance_releases.barangay_id', '=', 'barangays.id')
            ->select('allowance_releases.*', 'barangays.name as barangay_name')
            ->where('allowance_releases.id', $id)
            ->first();

        abort_if(!$release, 404);

        $beneficiaries = DB::table('allowances')
            ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->select(
                'allowances.*',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.last_name',
                'seniors.osca_id_no',
                'barangays.name as beneficiary_barangay'
            )
            ->where('allowances.allowance_release_id', $id)
            ->orderByRaw('CASE WHEN allowances.priority_rank IS NULL THEN 1 ELSE 0 END')
            ->orderBy('allowances.priority_rank')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->get();
        $allocatedAmount = (float) $beneficiaries->sum('amount');
        $claimedAmount = (float) $beneficiaries->where('status', 'Claimed')->sum('amount');
        $claimSummary = [
            'total' => $beneficiaries->count(),
            'claimed' => $beneficiaries->where('status', 'Claimed')->count(),
            'no_show' => $beneficiaries->where('status', 'No Show')->count(),
            'unclaimed' => $beneficiaries->where('status', 'Not Yet Claimed')->count(),
            'allocated_amount' => $allocatedAmount,
            'claimed_amount' => $claimedAmount,
        ];

        return view('admin.head.allowances.print_release', compact('release', 'beneficiaries', 'claimSummary'));
    }

    public function editAllowance($id)
    {
        $allowance = DB::table('allowances')
            ->join(
                'seniors',
                'allowances.senior_id',
                '=',
                'seniors.id'
            )
            ->join(
                'barangays',
                'seniors.barangay_id',
                '=',
                'barangays.id'
            )
            ->select(
                'allowances.*',
                'seniors.first_name',
                'seniors.last_name',
                'barangays.name as barangay'
            )
            ->where(
                'allowances.id',
                $id
            )
            ->first();

        return view(
            'admin.head.allowances.edit',
            compact('allowance')
        );
    }

    public function updateAllowance(
        Request $request,
        $id
    ) {
        DB::table('allowances')
            ->where('id', $id)
            ->update([
                'date_released' => $request->date_released,
                'remarks'       => $request->remarks,
                'status'        => $request->status,
                'updated_at'    => now(),
            ]);

        return redirect()
            ->route('admin.head.allowances')
            ->with(
                'success',
                'Allowance updated.'
            );
    }

    public function archiveAllowance($id)
    {
        $allowance = DB::table('allowances')
            ->where('id', $id)
            ->first();

        if ($allowance) {
            DB::table('archived_allowances')->insert([
                'senior_id'     => $allowance->senior_id,
                'date_released' => $allowance->date_released,
                'remarks'       => $allowance->remarks,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            DB::table('allowances')
                ->where('id', $id)
                ->delete();
        }

        return redirect()
            ->route('admin.head.allowances')
            ->with(
                'success',
                'Allowance archived.'
            );
    }

    public function restoreAllowance($id)
    {
        $archived = DB::table('archived_allowances')
            ->where('id', $id)
            ->first();

        if ($archived) {
            DB::table('allowances')->insert([
                'senior_id'     => $archived->senior_id,
                'date_released' => $archived->date_released,
                'remarks'       => $archived->remarks,
                'status'        => 'Not Yet Claimed',
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            DB::table('archived_allowances')
                ->where('id', $id)
                ->delete();
        }

        return redirect()
            ->route('admin.head.allowances')
            ->with(
                'success',
                'Allowance restored.'
            );
    }

    // =========================================================
    // ANNOUNCEMENTS
    // =========================================================

    public function announcements(Request $request)
    {
        $showArchived = $request->boolean('archived');

        $filters = $request->validate([
            'q' => 'nullable|string|max:255',
            'period' => 'nullable|in:today,upcoming,past',
            'category' => 'nullable|in:' . implode(',', array_keys(config('portal_content.announcement_categories'))),
            'status' => 'nullable|in:pending,approved,rejected',
            'audience' => 'nullable|in:Seniors,Officers,General',
        ]);
        $query = $filters['q'] ?? '';

        $announcements = DB::table('announcements')
            ->where('archived', $showArchived ? 1 : 0)
            ->when(!empty($filters['status']), fn ($q) => $q->where('approval_status', $filters['status']))
            ->when(!empty($filters['audience']), function ($q) use ($filters) {
                if ($filters['audience'] === 'General') {
                    $q->where(fn ($sub) => $sub->whereNull('audience')->orWhereNotIn('audience', ['Seniors', 'Officers']));
                } else {
                    $q->where('audience', $filters['audience']);
                }
            })
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('title', 'like', "%{$query}%")
                        ->orWhere('purpose', 'like', "%{$query}%")
                        ->orWhere('place', 'like', "%{$query}%");
                });
            })
            ->when(!empty($filters['period']), function ($q) use ($filters) {
                match ($filters['period']) {
                    'today' => $q->whereDate('date', today()->toDateString()),
                    'upcoming' => $q->whereDate('date', '>', today()->toDateString()),
                    default => $q->whereDate('date', '<', today()->toDateString()),
                };
            })
            ->when(!empty($filters['category']), fn ($q) => $q->where('category', $filters['category']))
            ->orderByRaw("CASE WHEN approval_status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('date')
            ->paginate(20)
            ->withQueryString();

        $today = today()->toDateString();
        $stats = [
            'total' => DB::table('announcements')
                ->where('archived', 0)
                ->where('approval_status', 'approved')
                ->count(),
            'upcoming' => DB::table('announcements')
                ->where('archived', 0)
                ->where('approval_status', 'approved')
                ->whereDate('date', '>', $today)
                ->count(),
            'today' => DB::table('announcements')
                ->where('archived', 0)
                ->where('approval_status', 'approved')
                ->whereDate('date', $today)
                ->count(),
            'archived' => DB::table('announcements')->where('archived', 1)->count(),
        ];
        // Review-status counts for the current (active or archived) list.
        $statusCounts = DB::table('announcements')
            ->where('archived', $showArchived ? 1 : 0)
            ->select('approval_status', DB::raw('COUNT(*) as total'))
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status');
        $stats['pending'] = (int) ($statusCounts['pending'] ?? 0);
        $stats['rejected'] = (int) ($statusCounts['rejected'] ?? 0);
        $stats['all'] = (int) $statusCounts->sum();
        $stats['approved'] = (int) ($statusCounts['approved'] ?? 0);

        return view(
            'admin.head.announcements.announcements',
            compact('announcements', 'stats', 'query', 'showArchived', 'filters') + ['barangays' => Schema::hasTable('barangays') ? DB::table('barangays')->orderBy('name')->get(['id', 'name']) : collect()]
        );
    }

    public function storeAnnouncement(Request $request)
    {
        // Posted at once to everyone it is for.
        $data = $request->validate(\App\Services\AnnouncementPublisher::rules());
        \App\Services\AnnouncementPublisher::publish($data, 'head_admin');

        return redirect()->route('admin.head.announcements')->with('success', 'Announcement posted. Everyone it is for can see it now.');
    }

    public function editAnnouncement($id)
    {
        $announcement = DB::table('announcements')
            ->find($id);
        abort_if(!$announcement, 404);

        return view(
            'admin.head.announcements.edit',
            compact('announcement')
        );
    }

    public function updateAnnouncement(
        Request $request,
        $id
    ) {
        DB::table('announcements')
            ->where('id', $id)
            ->update([
                'title'    => $request->title,
                'purpose'  => $request->purpose,
                'place'    => $request->place,
                'date'     => $request->date,
                'time'     => $request->time,
                'audience' => $request->audience,
            ]);

        return redirect()
            ->route('admin.head.announcements')
            ->with(
                'success',
                'Announcement updated.'
            );
    }

    public function archiveAnnouncement($id)
    {
        DB::table('announcements')
            ->where('id', $id)
            ->update([
                'archived' => 1
            ]);

        return redirect()
            ->route('admin.head.announcements')
            ->with(
                'success',
                'Announcement archived.'
            );
    }

    /** Publishes one pending announcement and emails its audience. Null when it is no longer pending. */
    private function approvePendingAnnouncement(int $id, bool $notifyEncoder = true): ?array
    {
            $notificationReport = null;
            $announcement = DB::transaction(function () use ($id) {
                $announcement = DB::table('announcements')
                    ->where('id', $id)
                    ->where('archived', 0)
                    ->where('approval_status', 'pending')
                    ->lockForUpdate()
                    ->first();

                if (!$announcement) {
                    return null;
                }

                $expired = $announcement->date < today()->toDateString();
                DB::table('announcements')->where('id', $id)->update([
                    'approval_status' => 'approved',
                    'reviewed_by' => session('admin_id'),
                    'reviewed_at' => now(),
                    'archived' => $expired ? 1 : 0,
                ]);

                $announcement->archived = $expired ? 1 : 0;
                return $announcement;
            });

            if (!$announcement) {
                return null;
            }

            if (!$announcement->archived) {
                $audience = strtolower(trim((string) $announcement->audience));
                if (in_array($audience, ['seniors', 'panglahatan', 'lahat ng senior citizens', 'all'], true)) {
                    $barangayIds = json_decode((string) ($announcement->barangay_ids ?? ''), true);
                    $barangayIds = is_array($barangayIds) ? array_map('intval', $barangayIds) : [];
                    if (!$barangayIds && !empty($announcement->barangay_id)) {
                        $barangayIds = [(int) $announcement->barangay_id];
                    }

                    $seniors = Senior::where('status', 'Approved')
                        ->where('active', 1)
                        ->where('is_deceased', 0)
                        ->when($barangayIds, fn ($query) => $query->whereIn('barangay_id', $barangayIds))
                        ->get();

                    // Bell notice in the senior portal, so seniors without email also see it.
                    \App\Models\Notification::notifySeniors(
                        $seniors->pluck('id'),
                        'new_announcement',
                        'Bagong anunsyo: ' . $announcement->title,
                        collect([
                            $announcement->date ? \Carbon\Carbon::parse($announcement->date)->format('M d, Y') : null,
                            $announcement->time ?: null,
                            $announcement->place ?: null,
                        ])->filter()->implode(' · '),
                        route('senior.announcements')
                    );

                    $notificationReport = app(SeniorEmailNotificationService::class)->sendToSeniorsWithReport(
                        $seniors,
                        'Bagong Announcement',
                        'May bagong announcement mula sa OSCA.',
                        [
                            'Announcement' => $announcement->title,
                            'Petsa' => $announcement->date,
                            'Oras' => $announcement->time,
                            'Lugar' => $announcement->place,
                            'Detalye' => $announcement->purpose,
                        ]
                    );
                }
            }

            if ($notifyEncoder) {
                $this->notifyEncoderOfReview('announcements', 'Announcement approved: ' . $announcement->title, 'The OSCA Head approved and published your announcement.');
            }

            return [$announcement, $notificationReport];
    }

    public function approveAnnouncement($id)
    {
            $result = $this->approvePendingAnnouncement((int) $id);
            if (!$result) {
                return back()->withErrors(['approval' => 'This announcement is no longer awaiting review.']);
            }
            [$announcement, $notificationReport] = $result;

            $redirect = redirect()->route('admin.head.announcements')
                ->with('success', $announcement->archived
                    ? 'Announcement approved and archived because its date has passed.'
                    : 'Announcement approved and published.');
            if ($notificationReport && ($notificationReport['email_failed'] > 0 || $notificationReport['email_skipped'] > 0)) {
                $redirect->with('warning', $this->notificationDeliveryWarning($notificationReport));
            }

            return $redirect;
    }

    public function rejectAnnouncement(Request $request, $id)
    {
            $note = $this->validatedReviewNote($request);
            if (!$this->rejectPendingContent('announcements', (int) $id, $note)) {
                return back()->withErrors(['approval' => 'This announcement is no longer awaiting review.']);
            }

            return redirect()->route('admin.head.announcements')
                ->with('success', 'Announcement rejected. Seniors will not see it.');
    }

    /** Publishes one pending event and emails its audience. Null when it is no longer pending. */
    private function approvePendingEvent(int $id, bool $notifyEncoder = true): ?array
    {
            $notificationReport = null;
            $event = DB::transaction(function () use ($id) {
                $event = DB::table('events')
                    ->where('id', $id)
                    ->where('archived', 0)
                    ->where('approval_status', 'pending')
                    ->lockForUpdate()
                    ->first();

                if (!$event) {
                    return null;
                }

                $expired = $event->date < today()->toDateString();
                DB::table('events')->where('id', $id)->update([
                    'approval_status' => 'approved',
                    'reviewed_by' => session('admin_id'),
                    'reviewed_at' => now(),
                    'archived' => $expired ? 1 : 0,
                    'updated_at' => now(),
                ]);

                $event->archived = $expired ? 1 : 0;
                return $event;
            });

            if (!$event) {
                return null;
            }

            if (!$event->archived) {
                \App\Models\Notification::notifyAdminsForRole(
                    'federation_president',
                    'event_ready_to_forward',
                    'Approved event to forward',
                    "OSCA Head approved \"{$event->title}\" ({$event->date}). Forward it to the Barangays.",
                    route('admin.federation.events')
                );
            }

            if (!$event->archived) {
                $audiences = array_map('trim', explode(',', (string) $event->target_audience));
                if (array_intersect($audiences, ['Seniors', 'Panglahatan', 'All'])) {
                    $barangayIds = DB::table('event_barangays')
                        ->where('event_id', $id)
                        ->pluck('barangay_id');
                    $seniors = Senior::where('status', 'Approved')
                        ->where('active', 1)
                        ->where('is_deceased', 0)
                        ->when($barangayIds->isNotEmpty(), fn ($query) => $query->whereIn('barangay_id', $barangayIds))
                        ->get();

                    \App\Models\Notification::notifySeniors(
                        $seniors->pluck('id'),
                        'new_event',
                        'Bagong event: ' . $event->title,
                        collect([
                            $event->date ? \Carbon\Carbon::parse($event->date)->format('M d, Y') : null,
                            $event->description ? \Illuminate\Support\Str::limit($event->description, 120) : null,
                        ])->filter()->implode(' · '),
                        route('senior.dashboard')
                    );

                    $notificationReport = app(SeniorEmailNotificationService::class)->sendToSeniorsWithReport(
                        $seniors,
                        'Bagong Event',
                        'May bagong event na maaaring para sa iyo.',
                        [
                            'Event' => $event->title,
                            'Petsa' => $event->date,
                            'Detalye' => $event->description ?: 'Tingnan ang portal para sa karagdagang detalye.',
                        ]
                    );
                }
            }

            if ($notifyEncoder) {
                $this->notifyEncoderOfReview('events', 'Event approved: ' . $event->title, 'The OSCA Head approved and published your event.');
            }

            return [$event, $notificationReport];
    }

    public function approveEvent($id)
    {
            $result = $this->approvePendingEvent((int) $id);
            if (!$result) {
                return back()->withErrors(['approval' => 'This event is no longer awaiting review.']);
            }
            [$event, $notificationReport] = $result;

            $redirect = redirect()->route('admin.head.events')
                ->with('success', $event->archived
                    ? 'Event approved and archived because its date has passed.'
                    : 'Event approved and published.');
            if ($notificationReport && ($notificationReport['email_failed'] > 0 || $notificationReport['email_skipped'] > 0)) {
                $redirect->with('warning', $this->notificationDeliveryWarning($notificationReport));
            }

            return $redirect;
    }

    /** Approve or reject several pending announcements or events in one go. */
    public function bulkReviewContent(Request $request, string $kind)
    {
        abort_unless(in_array($kind, ['announcements', 'events'], true), 404);
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:200',
            'ids.*' => 'integer',
            'decision' => 'required|in:approve,reject',
            'review_note' => 'required_if:decision,reject|nullable|string|max:500',
        ], [
            'ids.required' => 'Select at least one item.',
            'review_note.required_if' => 'Give the reason for rejecting, so the Encoder knows what to fix.',
        ]);

        $done = 0;
        $skipped = 0;
        $report = ['email_failed' => 0, 'email_skipped' => 0];
        foreach (array_unique(array_map('intval', $data['ids'])) as $id) {
            if ($data['decision'] === 'reject') {
                $ok = $this->rejectPendingContent($kind, $id, trim((string) $data['review_note']));
            } else {
                $result = $kind === 'announcements' ? $this->approvePendingAnnouncement($id, false) : $this->approvePendingEvent($id, false);
                $ok = $result !== null;
                if ($ok && $result[1]) {
                    $report['email_failed'] += $result[1]['email_failed'] ?? 0;
                    $report['email_skipped'] += $result[1]['email_skipped'] ?? 0;
                }
            }
            $ok ? $done++ : $skipped++;
        }

        $label = $kind === 'announcements' ? 'announcement' : 'event';
        if ($done > 0 && $data['decision'] === 'approve') {
            $this->notifyEncoderOfReview($kind, "{$done} {$label}(s) approved and published", 'The OSCA Head approved your submitted ' . $label . "s. Seniors can now see them.");
        }
        $message = $data['decision'] === 'approve'
            ? "{$done} {$label}(s) approved."
            : "{$done} {$label}(s) rejected.";
        if ($skipped > 0) {
            $message .= " {$skipped} skipped because they are no longer awaiting review.";
        }

        $redirect = redirect()->route($kind === 'announcements' ? 'admin.head.announcements' : 'admin.head.events', ['status' => 'pending'])
            ->with('success', $message);
        if ($report['email_failed'] > 0 || $report['email_skipped'] > 0) {
            $redirect->with('warning', $this->notificationDeliveryWarning($report));
        }

        return $redirect;
    }

    private function validatedReviewNote(Request $request): string
    {
        return trim($request->validate([
            'review_note' => 'required|string|max:500',
        ], [
            'review_note.required' => 'Give the reason for rejecting, so the Encoder knows what to fix.',
        ])['review_note']);
    }

    /** Rejects one pending announcement or event, keeps the Head's reason and tells the Encoder. */
    private function rejectPendingContent(string $kind, int $id, string $note): bool
    {
        $item = DB::table($kind)->where('id', $id)->where('archived', 0)->where('approval_status', 'pending')->first();
        if (!$item) {
            return false;
        }

        $update = ['approval_status' => 'rejected', 'reviewed_by' => session('admin_id'), 'reviewed_at' => now()];
        if (Schema::hasColumn($kind, 'review_note')) {
            $update['review_note'] = $note;
        }
        $updated = DB::table($kind)->where('id', $id)->where('approval_status', 'pending')->update($update);
        if (!$updated) {
            return false;
        }

        $label = $kind === 'announcements' ? 'Announcement' : 'Event';
        $this->notifyEncoderOfReview($kind, "{$label} rejected: {$item->title}", "Reason from the OSCA Head: {$note}");

        return true;
    }

    private function notifyEncoderOfReview(string $kind, string $title, string $message): void
    {
        \App\Models\Notification::notifyAdminsForRole(
            'encoder',
            $kind === 'announcements' ? 'announcement_reviewed' : 'event_reviewed',
            $title,
            $message,
            route($kind === 'announcements' ? 'admin.encoder.announcements' : 'admin.encoder.events')
        );
    }

    private function notificationDeliveryWarning(array $report): string
    {
        $parts = [];
        if ($report['email_failed'] > 0) {
            $parts[] = "{$report['email_failed']} email(s) could not be sent. Check the SMTP settings in the System Admin portal.";
        }
        if ($report['email_skipped'] > 0) {
            $parts[] = "Email was skipped for {$report['email_skipped']} senior(s) without an email address. They still get the notice in their portal.";
        }

        return implode(' ', $parts);
    }

    public function rejectEvent(Request $request, $id)
    {
            $note = $this->validatedReviewNote($request);
            if (!$this->rejectPendingContent('events', (int) $id, $note)) {
                return back()->withErrors(['approval' => 'This event is no longer awaiting review.']);
            }

            return redirect()->route('admin.head.events')
                ->with('success', 'Event rejected. Seniors will not see it.');
    }

    // =========================================================
    // REPORTS
    // =========================================================

    public function reports()
    {
        $summary = [
            'total_seniors' => DB::table('seniors')->count(),
            'total_services' => DB::table('service_applications')->count(),
            'service_outcomes' => $this->serviceOutcomeCounts(),
            'total_events' => DB::table('events')->count(),
            'archived_events' => DB::table('events')->where('archived', 1)->count(),
            'archived_announcements' => DB::table('announcements')->where('archived', 1)->count(),
            'archived_allowance_releases' => DB::table('allowance_releases')->where('archived', 1)->count(),
            'total_allowances' => DB::table('allowances')->count(),
            'total_incentives_claimed' => SeniorIncentives::outcomes()->claimed,
        ];

        return view(
            'admin.head.reports.reports',
            compact('summary')
        );
    }

    public function archivedRecords()
    {
        $archivedAnnouncements = DB::table('announcements')
            ->where('archived', 1)
            ->orderByDesc('date')
            ->get();

        $archivedEvents = DB::table('events')
            ->where('archived', 1)
            ->orderByDesc('date')
            ->get();

        $archivedAllowances = DB::table('allowance_releases')
            ->leftJoin('barangays', 'allowance_releases.barangay_id', '=', 'barangays.id')
            ->select(
                'allowance_releases.*',
                'barangays.name as barangay_name',
                DB::raw("CASE WHEN allowance_releases.release_type = 'pension' THEN 'Pension' WHEN allowance_releases.release_type = 'ayuda' THEN 'Ayuda' ELSE UPPER(COALESCE(allowance_releases.release_type, 'General')) END as category")
            )
            ->where('allowance_releases.archived', 1)
            ->orderByDesc('date_released')
            ->get();

        $archivedAllowancesByCategory = $archivedAllowances->groupBy(fn ($release) => $release->category ?? 'General');

        return view('admin.head.archived.index', compact(
            'archivedAnnouncements',
            'archivedEvents',
            'archivedAllowances',
            'archivedAllowancesByCategory'
        ));
    }

    public function reportSeniors(Request $request)
    {
        $query = DB::table('seniors')
            ->leftJoin(
                'barangays',
                'seniors.barangay_id',
                '=',
                'barangays.id'
            )
            ->select(
                'seniors.*',
                'barangays.name as barangay_name'
            );

        if ($request->filled('barangay')) {
            $query->where(
                'barangays.name',
                $request->barangay
            );
        }

        if ($request->filled('status')) {
            $query->where(
                'seniors.status',
                $request->status
            );
        }

        $seniors = $query
            ->orderBy('barangays.name')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->get();
        $seniorsByBarangay = $seniors
            ->groupBy(fn ($senior) => $senior->barangay_name ?: 'Unassigned')
            ->sortKeys();

        $barangays = DB::table('barangays')
            ->orderBy('name')
            ->get();

        return view(
            'admin.head.reports.seniors',
            compact('seniors', 'seniorsByBarangay', 'barangays')
        );
    }

    public function reportAttendance(Request $request)
    {
        $events = DB::table('events')
            ->orderByDesc('date')
            ->get();

        $query = DB::table('event_participants')
            ->join(
                'events',
                'event_participants.event_id',
                '=',
                'events.id'
            )
            ->join(
                'seniors',
                'event_participants.senior_id',
                '=',
                'seniors.id'
            )
            ->leftJoin(
                'barangays',
                'seniors.barangay_id',
                '=',
                'barangays.id'
            )
            ->select(
                'events.title as event_title',
                'events.date as event_date',
                'seniors.last_name',
                'seniors.first_name',
                'barangays.name as barangay',
                'event_participants.status'
            );

        if ($request->filled('event_id')) {
            $query->where(
                'event_participants.event_id',
                $request->event_id
            );
        }

        $attendances = $query
            ->orderByDesc('events.date')
            ->get();

        return view(
            'admin.head.reports.attendance',
            compact('attendances', 'events')
        );
    }

    public function reportAllowances(Request $request)
    {
        $query = DB::table('allowances')
            ->join(
                'seniors',
                'allowances.senior_id',
                '=',
                'seniors.id'
            )
            ->leftJoin(
                'barangays',
                'seniors.barangay_id',
                '=',
                'barangays.id'
            )
            ->select(
                'allowances.*',
                'seniors.first_name',
                'seniors.last_name',
                'barangays.name as barangay_name'
            );

        if ($request->filled('barangay')) {
            $query->where(
                'seniors.barangay_id',
                $request->barangay
            );
        }

        if ($request->filled('status')) {
            $query->where(
                'allowances.status',
                $request->status
            );
        }

        $allowances = $query
            ->orderByDesc(
                'allowances.date_released'
            )
            ->get();

        $barangays = DB::table('barangays')
            ->orderBy('name')
            ->get();

        return view(
            'admin.head.reports.allowances',
            compact(
                'allowances',
                'barangays'
            )
        );
    }

    public function reportClaimed()
    {
        $records = DB::table('allowances')
            ->orderByDesc('date_released')
            ->get();

        $total = $records->count();

        $claimed = $records
            ->where('status', 'Claimed')
            ->count();

        $unclaimed = $records
            ->where('status', 'Not Yet Claimed')
            ->count();

        return view(
            'admin.head.reports.claimed',
            compact(
                'records',
                'total',
                'claimed',
                'unclaimed'
            )
        );
    }

    public function reportMonthly(Request $request)
    {
        $month = $request->input(
            'month',
            now()->format('Y-m')
        );

        $start = $month . '-01';
        $end = date(
            'Y-m-t',
            strtotime($start)
        );

        $summary = [
            'new_seniors' => DB::table('seniors')
                ->whereBetween(
                    'created_at',
                    [
                        $start,
                        $end . ' 23:59:59'
                    ]
                )
                ->count(),

            'events' => DB::table('events')
                ->whereBetween(
                    'date',
                    [$start, $end]
                )
                ->count(),

            'allowances' => DB::table('allowances')
                ->whereBetween(
                    'date_released',
                    [$start, $end]
                )
                ->count(),

            'services' => DB::table('service_applications')
                ->whereBetween(
                    'created_at',
                    [
                        $start,
                        $end . ' 23:59:59'
                    ]
                )
                ->count(),
        ];

        // The records behind each number, shown as tables in the printed report.
        $has = fn (string $table, string $column) => \Illuminate\Support\Facades\Schema::hasColumn($table, $column);
        $details = [
            'new_seniors' => DB::table('seniors')
                ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
                ->whereBetween('seniors.created_at', [$start, $end . ' 23:59:59'])
                ->orderBy('seniors.created_at')
                ->get(['seniors.last_name', 'seniors.first_name', 'seniors.middle_name', 'seniors.birthdate', 'seniors.gender',
                    'seniors.status', 'seniors.created_at', 'barangays.name as barangay_name']),
            'events' => DB::table('events')
                ->whereBetween('date', [$start, $end])
                ->orderBy('date')
                ->get(array_values(array_filter(['title', 'date', $has('events', 'category') ? 'category' : null,
                    $has('events', 'target_audience') ? 'target_audience' : null, $has('events', 'approval_status') ? 'approval_status' : null]))),
            // One row per release: how many seniors, how many claimed, and the amount.
            'allowances' => $has('allowances', 'allowance_release_id') && \Illuminate\Support\Facades\Schema::hasTable('allowance_releases')
                ? DB::table('allowances')
                    ->leftJoin('allowance_releases', 'allowances.allowance_release_id', '=', 'allowance_releases.id')
                    ->whereBetween('allowances.date_released', [$start, $end])
                    ->groupBy('allowances.allowance_release_id')
                    ->orderBy(DB::raw('MIN(allowances.date_released)'))
                    ->select('allowances.allowance_release_id',
                        DB::raw($has('allowance_releases', 'title') ? 'MAX(allowance_releases.title) as title' : 'NULL as title'),
                        DB::raw($has('allowance_releases', 'release_type') ? 'MAX(allowance_releases.release_type) as release_type' : 'NULL as release_type'),
                        DB::raw($has('allowance_releases', 'funding_agency') ? 'MAX(allowance_releases.funding_agency) as funding_agency' : 'NULL as funding_agency'),
                        DB::raw('MIN(allowances.date_released) as date_released'),
                        DB::raw('COUNT(*) as beneficiaries'),
                        DB::raw("SUM(CASE WHEN allowances.status = 'Claimed' THEN 1 ELSE 0 END) as claimed"),
                        DB::raw($has('allowances', 'amount') ? 'SUM(allowances.amount) as amount' : 'NULL as amount'))
                    ->get()
                : collect(),
            'services' => DB::table('service_applications')
                ->leftJoin('seniors', 'service_applications.senior_id', '=', 'seniors.id')
                ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
                ->whereBetween('service_applications.created_at', [$start, $end . ' 23:59:59'])
                ->orderBy('service_applications.created_at')
                ->get(['service_applications.service_name', 'service_applications.step_status', 'service_applications.created_at',
                    'seniors.last_name', 'seniors.first_name', 'barangays.name as barangay_name']),
        ];
        $period = \Carbon\Carbon::parse($start)->format('F Y');

        return view(
            'admin.head.reports.monthly',
            compact('summary', 'month', 'details', 'period')
        );
    }

    public function reportBarangay()
    {
        $barangayData = DB::table('seniors')
            ->leftJoin(
                'barangays',
                'seniors.barangay_id',
                '=',
                'barangays.id'
            )
            ->select(
                'barangays.name as barangay',
                DB::raw('COUNT(*) as total'),
                DB::raw(
                    "SUM(
                        CASE
                            WHEN seniors.gender IN ('Male','Lalaki')
                            THEN 1
                            ELSE 0
                        END
                    ) as male"
                ),
                DB::raw(
                    "SUM(
                        CASE
                            WHEN seniors.gender IN ('Female','Babae')
                            THEN 1
                            ELSE 0
                        END
                    ) as female"
                ),
                DB::raw(
                    "SUM(
                        CASE
                            WHEN seniors.status = 'Approved'
                            THEN 1
                            ELSE 0
                        END
                    ) as approved"
                ),
                DB::raw(
                    "SUM(
                        CASE
                            WHEN seniors.status = 'Pending'
                            THEN 1
                            ELSE 0
                        END
                    ) as pending"
                )
            )
            ->groupBy('barangays.name')
            ->orderBy('barangays.name')
            ->get();

        return view(
            'admin.head.reports.barangay',
            compact('barangayData')
        );
    }

    public function reportHealth(Request $request, SeniorHealthFlags $healthFlags)
    {
        $query = DB::table('senior_health_updates')
            ->join(
                'seniors',
                'senior_health_updates.senior_id',
                '=',
                'seniors.id'
            )
            ->leftJoin(
                'barangays',
                'seniors.barangay_id',
                '=',
                'barangays.id'
            )
            ->select(
                'senior_health_updates.*',
                'seniors.first_name',
                'seniors.last_name',
                'barangays.name as barangay_name'
            );

        if ($request->filled('quarter')) {
            $query->where(
                'senior_health_updates.quarter',
                $request->quarter
            );
        }

        if ($request->filled('year')) {
            $query->where(
                'senior_health_updates.year',
                $request->year
            );
        }

        $updates = $query
            ->orderByDesc(
                'senior_health_updates.submitted_at'
            )
            ->get();

        $currentQuarter =
            \App\Models\SeniorHealthUpdate::currentQuarter();

        $currentYear = now()->year;

        $totalSeniors = DB::table('seniors')
            ->where('status', 'Approved')
            ->count();

        $submittedThisQuarter = DB::table(
            'senior_health_updates'
        )
            ->where('quarter', $currentQuarter)
            ->where('year', $currentYear)
            ->count();

        $illnessSnapshots = DB::table('senior_health_update_illnesses')
            ->whereIn('health_update_id', $updates->pluck('id'))
            ->get()
            ->groupBy('health_update_id');

        $allFlags = $healthFlags->flagged();
        $flagged = $healthFlags->flagged($request->only(['barangay_id', 'search', 'level', 'illness']));
        $priorityCount = $allFlags->where('level', SeniorHealthFlags::URGENT)->count();
        $barangays = DB::table('barangays')->orderBy('name')->get(['id', 'name']);
        $illnessOptions = array_keys(\App\Models\SeniorIllness::standardList());

        return view(
            'admin.head.reports.health',
            compact(
                'updates',
                'illnessSnapshots',
                'currentQuarter',
                'currentYear',
                'totalSeniors',
                'submittedThisQuarter',
                'allFlags',
                'flagged',
                'priorityCount',
                'barangays',
                'illnessOptions'
            )
        );
    }

    /** Check-up recommendation for a flagged senior. The Head reviews and edits it before printing. */
    public function healthLetter(int $senior, SeniorHealthFlags $healthFlags)
    {
        $item = $healthFlags->forSenior($senior);
        if (!$item?->level) {
            return redirect()->route('admin.reports.health')
                ->with('warning', 'This senior has no untreated illness on record, so no letter is needed.');
        }

        $conditions = $healthFlags->letterConditions($item);
        $values = [
            'name' => $item->full_name,
            'age' => (string) $item->age,
            'barangay' => $item->barangay_name,
            'conditions' => $conditions->isEmpty() ? 'a health concern that needs assessment' : $conditions->implode(', '),
        ];
        $paragraphs = preg_split('/\R\s*\R/', trim(EmailTemplates::text(EmailTemplates::HEALTH_LETTER_KEY, 'body', $values)));
        if ($item->level === SeniorHealthFlags::URGENT) {
            array_splice($paragraphs, -1, 0, [EmailTemplates::text(EmailTemplates::HEALTH_LETTER_KEY, 'after', $values)]);
        }

        $signatory = DB::table('osca_members')
            ->where('group_key', 'office_leader')
            ->where('position', 'like', '%OSCA Head%')
            ->whereNull('archived_at')
            ->first(['member_name', 'position']);

        app(AuditLogService::class)->log(
            'health_letter_opened',
            'senior',
            $item->senior_id,
            $item->full_name,
            'Opened a health check-up recommendation letter.'
        );

        return view('admin.head.reports.health_letter', [
            'item' => $item,
            'title' => EmailTemplates::text(EmailTemplates::HEALTH_LETTER_KEY, 'heading', $values),
            'paragraphs' => $paragraphs,
            'signatory' => $signatory,
        ]);
    }

        public function reportServices(Request $request)
    {
        $query = DB::table('service_applications')
            ->leftJoin(
                'seniors',
                'service_applications.senior_id',
                '=',
                'seniors.id'
            )
            ->select(
                'service_applications.*',
                'service_applications.service_name',
                'seniors.first_name',
                'seniors.last_name'
            );

        if ($request->filled('service_name')) {
            $query->where('service_applications.service_name', $request->input('service_name'));
        }
        if ($request->filled('status')) {
            $query->where('service_applications.step_status', $request->input('status'));
        }
        if (in_array($request->input('outcome'), self::SERVICE_OUTCOMES, true)) {
            $this->applyServiceOutcomeFilter($query, $request->input('outcome'));
        }
        if ($request->filled('barangay')) {
            $query->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
                ->where('barangays.name', 'like', '%' . trim((string) $request->input('barangay')) . '%');
        }
        if ($request->filled('search')) {
            $term = '%' . trim((string) $request->input('search')) . '%';
            $query->where(function ($searchQuery) use ($term) {
                $searchQuery->where('seniors.first_name', 'like', $term)
                    ->orWhere('seniors.last_name', 'like', $term);
            });
        }

        $applications = $query
            ->orderByDesc(
                'service_applications.created_at'
            )
            ->get();

        $reportSummary = [
            'total' => $applications->count(),
            'pending' => $applications->whereNotIn('step_status', ['Claimed', 'Rejected'])->count(),
            'completed' => $applications->where('step_status', 'Claimed')->count(),
            'rejected' => $applications->where('step_status', 'Rejected')->count(),
        ];

        return view(
            'admin.head.reports.services',
            compact('applications', 'reportSummary')
        );
    }

    public function reportPdf($id)
    {
        $senior = DB::table('seniors')->find($id);

        if (!$senior) {
            abort(404);
        }

        $pdf = Pdf::loadView(
            'admin.reports.pdf',
            compact('senior')
        );
        $pdf->setPaper('a4', 'portrait')->render();
        $footerFont = $pdf->getDomPDF()->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $pdf->getDomPDF()->getCanvas()->page_text(
            450,
            820,
            'Page {PAGE_NUM} of {PAGE_COUNT}',
            $footerFont,
            8,
            [0, 0, 0]
        );

        return $pdf->download(
            'Senior_' . $senior->id . '_Report.pdf'
        );
    }
}
