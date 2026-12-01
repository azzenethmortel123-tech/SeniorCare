{{-- "To-do": work waiting on the signed-in admin. Items come from App\Services\AdminTodoList. --}}
@php($todoItems = app(\App\Services\AdminTodoList::class)->forCurrentAdmin())
<section class="osca-todo {{ $todoItems->isEmpty() ? 'is-clear' : '' }}" aria-labelledby="oscaTodoTitle">
    <header class="osca-todo-head">
        <div>
            <h2 id="oscaTodoTitle"><i class="bi bi-list-check"></i> To-do</h2>
            <p>
                @if($todoItems->isEmpty())
                    You are all caught up!
                @else
                    {{ $todoItems->count() }} kind(s) of work waiting for you · {{ number_format($todoItems->sum('count')) }} item(s) in total
                @endif
            </p>
        </div>
        <span class="osca-todo-date"><i class="bi bi-calendar3"></i> {{ now()->format('l, M d, Y') }}</span>
    </header>

    @if($todoItems->isEmpty())
        <div class="osca-todo-clear">
            <span class="osca-todo-clear-icon"><i class="bi bi-check2-circle"></i></span>
            <span>Nothing needs your action right now. New work will appear here.</span>
        </div>
    @else
        <ul class="osca-todo-list">
            @foreach($todoItems as $todo)
                <li>
                    <a href="{{ $todo['url'] }}" class="osca-todo-item tone-{{ $todo['tone'] }}" data-todo="{{ $todo['key'] }}">
                        <span class="osca-todo-icon"><i class="bi {{ $todo['icon'] }}"></i></span>
                        <span class="osca-todo-body">
                            <span class="osca-todo-label">{{ $todo['label'] }}</span>
                            <span class="osca-todo-hint">{{ $todo['hint'] }}</span>
                        </span>
                        <span class="osca-todo-count" aria-label="{{ $todo['count'] }} to do">{{ number_format($todo['count']) }}</span>
                        <span class="osca-todo-action">{{ $todo['action'] }} <i class="bi bi-arrow-right"></i></span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
