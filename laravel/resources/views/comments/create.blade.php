@extends('layouts.app')

@section('title', 'Добавить комментарий')

@section('content')
    <section class="page-card article-editor">
        <a class="text-link" href="{{ route('articles.show', $article) }}#comments">← К статье</a>
        <h1>Добавить комментарий</h1>
        <p>{{ $article->name }}</p>
        <form class="article-form" method="POST" action="{{ route('articles.comments.store', $article) }}">
            @csrf
            @include('comments.fields')
            <button type="submit" class="button">Добавить комментарий</button>
        </form>
    </section>
@endsection
