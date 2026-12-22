<details class="notifications">
    <summary>Уведомления <span class="notice-count">{{ $notices->count() }}</span></summary>
    <div class="notice-panel">
        @forelse ($notices as $notice)
            <form method="POST" action="{{ route('notifications.open', $notice->id) }}">
                @csrf
                <button type="submit">
                    <time datetime="{{ $notice->created_at->toAtomString() }}">{{ $notice->created_at->format('d.m.Y H:i') }}</time>
                    {{ $notice->data['name'] }}
                </button>
            </form>
        @empty
            <p>Нет непрочитанных уведомлений</p>
        @endforelse
    </div>
</details>
