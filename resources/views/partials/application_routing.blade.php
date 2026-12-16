{{-- Responsible office and who acts next on one application. Needs $app with ->routing (ApplicationRouting::for). --}}
@php $route = $app->routing ?? \App\Services\ApplicationRouting::for($app); @endphp
<div class="app-route">
    @unless($route['done'])<div>With: <strong>{{ $route['with'] }}</strong>@if($route['next'])<span class="d-block text-muted">Next: {{ $route['next'] }}</span>@endif</div>@endunless
    <div class="text-muted">Office: {{ $route['office'] }}</div>
</div>
