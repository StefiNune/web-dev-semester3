@can('moderate')
<div class="article-actions">
    <a class="text-link" href="{{ route('articles.edit', $article) }}">Редактировать</a>
    <form method="POST" action="{{ route('articles.destroy', $article) }}" onsubmit="return confirm('Удалить эту статью?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="delete-button">Удалить</button>
    </form>
</div>
@endcan
