{{-- "Dadalo ka ba?" for an event or a payout. Needs: $kind (event|payout), $refId, $answer (going|not_going|null). --}}
@once
<style>
    .sc-rsvp { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--sc-line); }
    .sc-rsvp-q { font-weight: 600; color: var(--sc-ink); margin-right: 4px; }
    .sc-rsvp button { display: inline-flex; align-items: center; gap: 6px; min-height: 42px; padding: 6px 14px; border: 2px solid var(--sc-green); border-radius: 999px; background: #fff; color: var(--sc-green); font-weight: 600; font-size: .95rem; cursor: pointer; }
    .sc-rsvp button.is-no { border-color: var(--sc-muted); color: var(--sc-text); }
    .sc-rsvp button[aria-pressed="true"] { background: var(--sc-green); color: #fff; border-color: var(--sc-green); }
    .sc-rsvp button.is-no[aria-pressed="true"] { background: var(--sc-muted); border-color: var(--sc-muted); color: #fff; }
    .sc-rsvp-note { flex-basis: 100%; color: var(--sc-muted); font-size: .88rem; }
    @media (max-width: 576px) { .sc-rsvp button { flex: 1 1 0; justify-content: center; } .sc-rsvp-q { flex-basis: 100%; } }
</style>
@endonce
<form method="POST" action="{{ route('senior.rsvp') }}" class="sc-rsvp" id="{{ $kind }}-{{ $refId }}">
    @csrf
    <input type="hidden" name="kind" value="{{ $kind }}">
    <input type="hidden" name="ref_id" value="{{ $refId }}">
    <span class="sc-rsvp-q">{{ $kind === 'payout' ? __('Will you come to claim it?') : __('Will you attend?') }}</span>
    <button type="submit" name="answer" value="going" aria-pressed="{{ ($answer ?? null) === 'going' ? 'true' : 'false' }}"><i class="bi bi-check-circle" aria-hidden="true"></i> {{ __('Yes, I will come') }}</button>
    <button type="submit" name="answer" value="not_going" class="is-no" aria-pressed="{{ ($answer ?? null) === 'not_going' ? 'true' : 'false' }}"><i class="bi bi-x-circle" aria-hidden="true"></i> {{ __('I cannot come') }}</button>
    @if(($answer ?? null) === 'going')
        <span class="sc-rsvp-note">{{ __('You said you will come. We will remind you a day before.') }}</span>
    @elseif(($answer ?? null) === 'not_going')
        <span class="sc-rsvp-note">{{ $kind === 'payout' ? __('You said you cannot come. You can send a representative with your authorization letter.') : __('You said you cannot come.') }}</span>
    @endif
</form>
