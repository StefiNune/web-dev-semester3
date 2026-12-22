@extends('layouts.app')

@section('title', 'Модерация комментариев')

@section('content')
    <section class="page-card">
        <h1>Модерация комментариев</h1>
        @if ($comments->total())
            <p>Ожидают проверки — {{ $comments->total() }}</p>
        @endif
        @forelse ($comments as $comment)
            <article class="comment-card">
                <a class="text-link" href="{{ route('articles.show', $comment->article) }}">{{ $comment->article->name }}</a>
                <div class="comment-meta">
                    <strong>{{ $comment->author }}</strong>
                    <time datetime="{{ $comment->updated_at->toAtomString() }}">{{ $comment->updated_at->format('d.m.Y H:i') }}</time>
                </div>
                <p class="comment-body">{{ $comment->body }}</p>
                <div class="article-actions">
                    <form method="POST" action="{{ route('moderation.approve', $comment) }}">
                        @csrf
                        @method('PATCH')
                        <button class="button" type="submit">Принять</button>
                    </form>
                    <form method="POST" action="{{ route('moderation.reject', $comment) }}">
                        @csrf
                        @method('PATCH')
                        <button class="delete-button" type="submit">Отклонить</button>
                    </form>
                </div>
            </article>
        @empty
            <p>Нет комментариев, ожидающих проверки.</p>
        @endforelse
        {{ $comments->links('pagination.site') }}
    </section>
@endsection
