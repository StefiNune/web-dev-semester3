@can('update', $comment)
<div class="article-actions">
    <a class="text-link" href="{{ route('articles.comments.edit', [$article, $comment]) }}">Редактировать</a>
    <form method="POST" action="{{ route('articles.comments.destroy', [$article, $comment]) }}" onsubmit="return confirm('Удалить этот комментарий?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="delete-button">Удалить</button>
    </form>
</div>
@endcan
