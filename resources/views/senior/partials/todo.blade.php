{{-- "Kailangan mong gawin": first thing on the senior Home. Items come from SeniorPortalController::seniorTodo(). --}}
<section class="sc-todo" aria-labelledby="todoTitle">
    <div class="sc-card-head">
        <h2 id="todoTitle"><i class="bi bi-list-task"></i> {{ __('Things to do') }}</h2>
    </div>
    @if(!empty($todo))
        <ul class="sc-todo-list">
            @foreach($todo as $item)
                <li class="sc-todo-item {{ $item['tone'] }}">
                    <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                    <div class="sc-todo-body">
                        <strong>{{ $item['title'] }}</strong>
                        @if(!empty($item['detail']))<span>{{ $item['detail'] }}</span>@endif
                    </div>
                    @if(!empty($item['url']))
                        <a href="{{ $item['url'] }}" class="sc-btn small">{{ $item['label'] }} <i class="bi bi-arrow-right"></i></a>
                    @endif
                </li>
            @endforeach
        </ul>
    @else
        <div class="sc-todo-clear"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>{{ __('You have nothing to do right now. We will tell you here when something needs your action.') }}</div>
    @endif
</section>
