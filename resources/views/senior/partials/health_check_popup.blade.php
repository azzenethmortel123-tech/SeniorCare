{{-- Health check that pops up after signing in, verified or not. It cannot be closed until answered.
     Needs $healthCheckSenior (row from the seniors table). --}}
@php
    $illnessChoices = \App\Models\SeniorIllness::choicesFor(\Illuminate\Support\Facades\DB::table('senior_illnesses')->where('senior_id', $healthCheckSenior->id)->get());
@endphp
<dialog class="sc-dialog sc-health-check" id="seniorHealthCheck" data-sc-locked aria-labelledby="seniorHealthCheckTitle">
    <form method="POST" action="{{ route('senior.health_profile.check') }}" class="sc-dialog-box" id="seniorHealthCheckForm">
        @csrf
        <div class="sc-dialog-head">
            <h2 id="seniorHealthCheckTitle"><i class="bi bi-heart-pulse text-success me-1"></i>{{ __('Your Health Check') }}</h2>
        </div>
        <div class="sc-dialog-body">
            @if($errors->any())
                <div class="sc-notice tone-red" role="alert"><i class="bi bi-x-circle-fill" aria-hidden="true"></i><span>{{ $errors->first() }}</span></div>
            @endif
            @if(\Illuminate\Support\Facades\Schema::hasColumn('seniors', 'mobility_status'))
                <label class="sc-label" for="hcMobility">{{ __('How well can you walk?') }}</label>
                <select id="hcMobility" name="mobility_status" class="form-select mb-3" required>
                    <option value="">{{ __('Choose') }}</option>
                    @foreach(\App\Models\Senior::MOBILITY as $value => $label)
                        <option value="{{ $value }}" @selected(old('mobility_status', $healthCheckSenior->mobility_status ?? null) === $value)>{{ __($value) }}</option>
                    @endforeach
                </select>
            @endif
            <p class="mb-2">{{ __('Tick each illness you have, then answer if it is being treated.') }}</p>
            <div class="sc-hc-list">
                @foreach($illnessChoices as $name => $choice)
                    @php
                        $current = $choice['current'];
                        $field = 'illnesses[' . $loop->index . ']';
                    @endphp
                    <div class="sc-hc-row">
                        <input type="hidden" name="{{ $field }}[name]" value="{{ $name }}">
                        <label class="sc-hc-name">
                            <input type="checkbox" class="form-check-input m-0" name="{{ $field }}[selected]" value="1" data-hc-toggle @checked($current)>
                            <span>{{ $choice['label'] }}</span>
                        </label>
                        <div class="sc-hc-answer" data-hc-answer @unless($current) hidden @endunless>
                            <label><input type="radio" name="{{ $field }}[treatment_status]" value="Oo" @checked(($current->treatment_status ?? null) === 'Oo') @if($current) required @endif> {{ __('Being treated') }}</label>
                            <label><input type="radio" name="{{ $field }}[treatment_status]" value="Hindi" @checked($current && $current->treatment_status !== 'Oo')> {{ __('Not treated') }}</label>
                        </div>
                    </div>
                @endforeach
                <div class="sc-hc-row">
                    <div class="sc-hc-name flex-grow-1">
                        <label class="visually-hidden" for="hcOtherIllness">{{ __('Other illness') }}</label>
                        <input type="text" class="form-control" id="hcOtherIllness" name="other_illness_name" maxlength="50" placeholder="{{ __('Others (not on the list)') }}" data-hc-other>
                    </div>
                    <div class="sc-hc-answer" data-hc-other-answer hidden>
                        <label><input type="radio" name="other_illness_treatment" value="Oo"> {{ __('Being treated') }}</label>
                        <label><input type="radio" name="other_illness_treatment" value="Hindi"> {{ __('Not treated') }}</label>
                    </div>
                </div>
            </div>
            <label class="sc-hc-none">
                <input type="checkbox" class="form-check-input m-0" name="no_illness" value="1" id="hcNoIllness" @checked(!empty($healthCheckSenior->has_illnesses) && $healthCheckSenior->has_illnesses === 'No')>
                <span>{{ __('I have no illness') }}</span>
            </label>
        </div>
        <div class="sc-dialog-foot">
            <button type="submit" class="sc-btn small"><i class="bi bi-check2"></i> {{ __('Save') }}</button>
        </div>
    </form>
</dialog>
<style>
    .sc-hc-list { border: 1px solid var(--sc-line); border-radius: 4px; }
    .sc-hc-row { display: flex; flex-wrap: wrap; gap: 6px 12px; align-items: center; justify-content: space-between; padding: 9px 12px; border-bottom: 1px solid var(--sc-line); }
    .sc-hc-row:last-child { border-bottom: 0; }
    .sc-hc-name { display: flex; gap: 10px; align-items: center; margin: 0; }
    .sc-hc-answer { display: flex; flex-wrap: wrap; gap: 4px 14px; font-size: .92rem; }
    .sc-hc-answer[hidden] { display: none; }
    .sc-hc-answer label { display: inline-flex; gap: 5px; align-items: center; }
    .sc-hc-none { display: flex; gap: 10px; align-items: center; margin-top: 12px; font-weight: 500; }
    .sc-health-check .sc-dialog-body { overflow-y: auto; }
    .sc-health-check .sc-dialog-body:focus-visible { outline: 0; }
    .sc-health-check .sc-dialog-foot { padding-top: 12px; }
</style>
<script>
    (() => {
        const dialog = document.getElementById('seniorHealthCheck');
        const form = document.getElementById('seniorHealthCheckForm');
        const none = document.getElementById('hcNoIllness');
        const other = form.querySelector('[data-hc-other]');
        const otherAnswer = form.querySelector('[data-hc-other-answer]');

        const showAnswer = (answer, show) => {
            answer.hidden = !show;
            const radios = answer.querySelectorAll('input[type="radio"]');
            radios[0].required = show;
            if (!show) radios.forEach((radio) => { radio.checked = false; });
        };
        form.querySelectorAll('[data-hc-toggle]').forEach((box) => box.addEventListener('change', () => {
            showAnswer(box.closest('.sc-hc-row').querySelector('[data-hc-answer]'), box.checked);
            if (box.checked) none.checked = false;
        }));
        other.addEventListener('input', () => {
            showAnswer(otherAnswer, other.value.trim() !== '');
            if (other.value.trim() !== '') none.checked = false;
        });
        none.addEventListener('change', () => {
            if (!none.checked) return;
            form.querySelectorAll('[data-hc-toggle]:checked').forEach((box) => {
                box.checked = false;
                box.dispatchEvent(new Event('change'));
            });
            none.checked = true;
            other.value = '';
            showAnswer(otherAnswer, false);
        });

        // Esc and the backdrop do not close it: it has to be answered first.
        dialog.addEventListener('cancel', (event) => event.preventDefault());
        dialog.showModal();
    })();
</script>
