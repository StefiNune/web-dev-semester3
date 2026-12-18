@extends('layouts.app')

@section('title', 'Редактировать статью')

@section('content')
    <section class="page-card article-editor">
        <a class="text-link" href="{{ route('articles.show', $article) }}">← К статье</a>
        <h1>Редактировать статью</h1>
        <form class="article-form" method="POST" action="{{ route('articles.update', $article) }}">
            @csrf
            @method('PUT')
            @include('articles.fields')
            <button type="submit" class="button">Сохранить изменения</button>
        </form>
    </section>
@endsection
