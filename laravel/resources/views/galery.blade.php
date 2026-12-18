@extends('layouts.app')

@section('title', $article->name)

@section('content')
    <article class="page-card gallery">
        <a class="text-link" href="{{ route('home') }}">← Все новости</a>
        <time class="article-date" datetime="{{ $article->date->format('Y-m-d') }}">{{ $article->date->format('d.m.Y') }}</time>
        <h1>{{ $article->name }}</h1>
        <figure class="gallery-image">
            <img src="{{ asset($article->full_image) }}" alt="{{ $article->name }}">
        </figure>
        <p class="article-description">{{ $article->description }}</p>
        @include('articles.actions')
        @include('comments.list')
    </article>
@endsection
