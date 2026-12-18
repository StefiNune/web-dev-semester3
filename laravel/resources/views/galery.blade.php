@extends('layouts.app')

@section('title', $article['name'])

@section('content')
    <article class="page-card gallery">
        <a class="text-link" href="{{ route('home') }}">← Все новости</a>
        <p class="article-date">{{ $article['date'] }}</p>
        <h1>{{ $article['name'] }}</h1>
        <figure class="gallery-image">
            <img src="{{ asset($article['full_image']) }}" alt="{{ $article['name'] }}">
        </figure>
        <p class="article-description">{{ $article['desc'] }}</p>
    </article>
@endsection
