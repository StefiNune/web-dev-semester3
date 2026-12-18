@extends('layouts.app')

@section('title', 'Главная')

@section('content')
    <section class="news">
        <h1>Новости</h1>
        <p class="lead">Добро пожаловать на Веб-практику! Здесь собраны статьи нашего учебного сайта.</p>

        <div class="article-grid">
            @forelse ($articles as $article)
                <article class="article-card">
                    <a class="article-preview" href="{{ route('galery', ['article' => $loop->iteration]) }}"
                       aria-label="Открыть изображение для статьи {{ $article['name'] }}">
                        <img src="{{ asset($article['preview_image']) }}" alt="{{ $article['name'] }}">
                    </a>
                    <div class="article-content">
                        <span class="article-date">{{ $article['date'] }}</span>
                        <h2>{{ $article['name'] }}</h2>
                        <p>{{ $article['shortDesc'] ?? \Illuminate\Support\Str::limit($article['desc'], 150) }}</p>
                        <a class="text-link" href="{{ route('galery', ['article' => $loop->iteration]) }}">Подробнее →</a>
                    </div>
                </article>
            @empty
                <p>Пока нет опубликованных статей.</p>
            @endforelse
        </div>
    </section>
@endsection
