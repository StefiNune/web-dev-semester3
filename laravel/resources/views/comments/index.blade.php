@extends('layouts.app')

@section('title', 'Комментарии')

@section('content')
    <section class="page-card">
        <a class="text-link" href="{{ route('articles.show', $article) }}">← К статье</a>
        <h1>{{ $article->name }}</h1>
        @include('comments.list')
    </section>
@endsection
