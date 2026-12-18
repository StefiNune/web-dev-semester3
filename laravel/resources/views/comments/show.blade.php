@extends('layouts.app')

@section('title', 'Комментарий')

@section('content')
    <article class="page-card">
        <a class="text-link" href="{{ route('articles.show', $article) }}#comments">← К статье</a>
        <h1>Комментарий к статье</h1>
        <p>{{ $article->name }}</p>
        <div class="comment-card">
            <div class="comment-meta">
                <strong class="comment-author">{{ $comment->author }}</strong>
                <time datetime="{{ $comment->created_at->toAtomString() }}">{{ $comment->created_at->format('d.m.Y H:i') }}</time>
            </div>
            <p class="comment-body">{{ $comment->body }}</p>
            @include('comments.actions')
        </div>
    </article>
@endsection
