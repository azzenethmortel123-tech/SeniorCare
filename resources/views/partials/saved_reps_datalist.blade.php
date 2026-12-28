{{-- Suggestions for a "representative name" box from the senior's saved representatives.
     Usage: @include('partials.saved_reps_datalist', ['rows' => $rows]) (rows with senior_id, a list or a page)
     then list="saved-reps-{{ $row->senior_id }}" on the input. --}}
@php
    $repRows = $rows ?? [];
    $repRows = $repRows instanceof \Illuminate\Contracts\Pagination\Paginator ? $repRows->items() : $repRows;
@endphp
@foreach(\App\Services\SeniorRepresentatives::forMany(collect($repRows)->pluck('senior_id')) as $repSeniorId => $reps)
    <datalist id="saved-reps-{{ $repSeniorId }}">
        @foreach($reps as $rep)<option value="{{ $rep->full_name }}">{{ $rep->relation }}</option>@endforeach
    </datalist>
@endforeach
