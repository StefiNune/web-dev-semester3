@extends('layouts.app')

@section('title', 'Редактировать комментарий')

@section('content')
    <section class="page-card article-editor">
        <a class="text-link" href="{{ route('articles.show', $article) }}#comments">← К статье</a>
        <h1>Редактировать комментарий</h1>
        <p>{{ $article->name }}</p>
        <form class="article-form" method="POST" action="{{ route('articles.comments.update', [$article, $comment]) }}">
            @csrf
            @method('PUT')
            @include('comments.fields')
            <button type="submit" class="button">Сохранить изменения</button>
        </form>
    </section>
@endsection
