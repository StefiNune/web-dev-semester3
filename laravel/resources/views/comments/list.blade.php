<section class="comments-section" id="comments">
    @if (session('comment_status'))
        <div class="status-message" role="status">{{ session('status') }}</div>
    @endif
    <div class="comments-heading">
        <h2>Комментарии ({{ $article->approvedComments->count() }})</h2>
        @can('create', \App\Models\Comment::class)
            <a class="button" href="{{ route('articles.comments.create', $article) }}">Добавить комментарий</a>
        @else
            <a class="text-link" href="{{ route('login') }}">Войдите, чтобы оставить комментарий</a>
        @endcan
    </div>

    @forelse ($article->approvedComments as $comment)
        <article class="comment-card" id="comment-{{ $comment->id }}">
            <div class="comment-meta">
                <a class="comment-author" href="{{ route('articles.comments.show', [$article, $comment]) }}">{{ $comment->author }}</a>
                <time datetime="{{ $comment->created_at->toAtomString() }}">{{ $comment->created_at->format('d.m.Y H:i') }}</time>
            </div>
            <p class="comment-body">{{ $comment->body }}</p>
            @include('comments.actions')
        </article>
    @empty
        <p>Пока нет комментариев. Оставьте первый!</p>
    @endforelse
</section>
