{{-- After an application is claimed: the senior rates the service once (1 to 5 stars, optional comment). Needs $app. --}}
@php $labels = [1 => __('Very poor'), 2 => __('Poor'), 3 => __('Okay'), 4 => __('Good'), 5 => __('Very good')]; @endphp
<div class="sc-fb" id="feedback-{{ $app->id }}">
    @if($app->feedback ?? null)
        <p class="sc-fb-done mb-0">
            <span class="sc-fb-stars" aria-label="{{ __(':n of 5 stars', ['n' => $app->feedback->rating]) }}">
                @for($i = 1; $i <= 5; $i++)<i class="bi {{ $i <= $app->feedback->rating ? 'bi-star-fill' : 'bi-star' }}" aria-hidden="true"></i>@endfor
            </span>
            {{ __('Thank you for your feedback.') }}
        </p>
    @else
        <form method="POST" action="{{ route('senior.applications.feedback', $app->id) }}" class="sc-fb-form">
            @csrf
            <fieldset>
                <legend>{{ __('How was the service?') }}</legend>
                <div class="sc-fb-choices">
                    @foreach($labels as $value => $label)
                        <label class="sc-fb-choice">
                            <input type="radio" name="rating" value="{{ $value }}" aria-label="{{ $value }}: {{ $label }}" required>
                            <span><i class="bi bi-star-fill" aria-hidden="true"></i> {{ $value }}<small>{{ $label }}</small></span>
                        </label>
                    @endforeach
                </div>
                <p class="sc-fb-scale" aria-hidden="true">1 = {{ $labels[1] }} · 5 = {{ $labels[5] }}</p>
            </fieldset>
            <label class="sc-fb-label" for="fbComment{{ $app->id }}">{{ __('Comment (optional)') }}</label>
            <textarea id="fbComment{{ $app->id }}" name="comment" class="form-control" rows="2" maxlength="{{ \App\Services\ServiceFeedback::COMMENT_MAX }}" placeholder="{{ __('What went well, or what should be better?') }}"></textarea>
            <button type="submit" class="sc-btn small mt-2"><i class="bi bi-send"></i> {{ __('Send feedback') }}</button>
        </form>
    @endif
</div>
@once
<style>
    .sc-fb { margin-top: 12px; padding: 12px 14px; border-radius: 12px; background: var(--sc-cream, #fbf7ec); }
    .sc-fb fieldset { margin: 0; padding: 0; border: 0; }
    .sc-fb legend { margin-bottom: 8px; font-size: 1rem; font-weight: 700; }
    .sc-fb-choices { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 6px; }
    .sc-fb-choice { position: relative; margin: 0; cursor: pointer; }
    .sc-fb-choice input { position: absolute; opacity: 0; inset: 0; }
    .sc-fb-choice span { display: flex; flex-direction: column; align-items: center; gap: 2px; padding: 8px 4px; border: 2px solid var(--sc-border, #d9d3c3); border-radius: 10px; background: #fff; font-weight: 700; text-align: center; }
    .sc-fb-choice span i { color: var(--sc-gold, #c89b2c); font-size: 1.2rem; }
    .sc-fb-choice small { font-weight: 400; font-size: .78rem; line-height: 1.15; overflow-wrap: anywhere; }
    .sc-fb-choice input:checked + span { border-color: var(--sc-green, #2f6b3a); background: var(--sc-green-soft, #e7f0e2); }
    .sc-fb-choice input:focus-visible + span { outline: 3px solid var(--sc-green, #2f6b3a); outline-offset: 2px; }
    .sc-fb-scale { display: none; margin: 6px 0 0; font-size: .85rem; }
    @media (max-width: 575.98px) {
        .sc-fb-choice small { display: none; }
        .sc-fb-scale { display: block; }
    }
    .sc-fb-label { display: block; margin: 10px 0 4px; font-weight: 600; }
    .sc-fb-stars i { color: var(--sc-gold, #c89b2c); }
    .sc-fb-done { font-weight: 600; }
</style>
@endonce
