@extends('admin.encoder.layout')

@section('title', 'Archives')

@section('page_title', 'Archives')

@section('page_subtitle', 'Archived Records: historical content and program records')

@section('page_actions')
<span class="text-muted small">Read-only archive</span>
@endsection

@section('styles')
<style>
        :root { --green:var(--os-forest-2, #225026); --bg:var(--os-ivory, #f4f6f9); --border:var(--os-border-strong, #cbd5e1); --muted:var(--os-text-2, #64748b); --width:260px; }
        body { margin:0; background:var(--bg); color:var(--os-text, #0f172a); font-family:Arial,Helvetica,sans-serif; font-size:.86rem; }
        .main-workspace { margin-left:var(--width); min-height:100vh; }
        .workspace-banner { display:flex; justify-content:space-between; align-items:center; padding:14px 28px; border-bottom:1px solid var(--border); background:#fff; }
        .dashboard-container { padding:20px 28px; }
        @media(max-width:991px){.main-workspace{margin-left:0}.dashboard-container{padding:15px}.workspace-banner{padding:12px 15px}}
    </style>
@endsection

@section('content')
@include('partials.archive_tabs', ['active' => 'records'])
        @php
            $archiveRecords = collect($archivedRecords)->map(fn ($record) => [
                'type' => $record->type,
                'title' => $record->title,
                'details' => $record->details ?? null,
                'location' => $record->location ?? null,
                'date' => $record->date ?? null,
                'status' => $record->status ?? 'Archived',
                'extra' => (array) ($record->extra ?? []),
                'links' => [],
            ]);
        @endphp
        @include('partials.archive_browser', [
            'records' => $archiveRecords,
            'intro' => 'Records past their coverage date, including the history of archived seniors.',
            'filters' => [
                ['key' => 'all', 'label' => 'All Archived', 'count' => $archiveRecords->count(), 'icon' => 'bi-archive-fill', 'tone' => 'green'],
                ['key' => 'Announcement', 'label' => 'Announcements', 'count' => $archiveRecords->where('type', 'Announcement')->count(), 'icon' => 'bi-megaphone-fill', 'tone' => 'gold'],
                ['key' => 'Event', 'label' => 'Events', 'count' => $archiveRecords->where('type', 'Event')->count(), 'icon' => 'bi-calendar-event-fill', 'tone' => 'teal'],
                ['key' => 'Senior', 'label' => 'Senior Records', 'count' => $archiveRecords->where('type', 'Senior')->count(), 'icon' => 'bi-person-vcard-fill', 'tone' => 'green'],
                ['key' => 'Allowance Release', 'label' => 'Allowance Releases', 'count' => $archiveRecords->where('type', 'Allowance Release')->count(), 'icon' => 'bi-cash-stack', 'tone' => 'slate'],
                ['key' => 'Deceased', 'label' => 'Deceased', 'count' => $archiveRecords->where('status', 'Deceased')->count(), 'icon' => 'bi-person-x-fill', 'tone' => 'red'],
                ['key' => 'Transferred', 'label' => 'Transferred', 'count' => $archiveRecords->where('status', 'Transferred')->count(), 'icon' => 'bi-arrow-left-right', 'tone' => 'slate'],
            ],
        ])
@endsection
