@extends('layouts.app')

@section('title', 'Главная')

@section('content')
    <section class="news">
        <div class="news-heading"><h1>Новости</h1>@can('create', \App\Models\Article::class)<a class="button" href="{{ route('articles.create') }}">+ Создать статью</a>@endcan</div>
        <p class="lead">Добро пожаловать на Веб-практику! Здесь собраны статьи нашего учебного сайта.</p>

        <div class="article-grid">
            @forelse ($articles as $article)
                <article class="article-card">
                    <a class="article-preview" href="{{ route('galery', ['article' => $article]) }}"
                       aria-label="Открыть изображение для статьи {{ $article->name }}">
                        <img src="{{ asset($article->preview_image) }}" alt="{{ $article->name }}">
                    </a>
                    <div class="article-content">
                        <time class="article-date" datetime="{{ $article->date->format('Y-m-d') }}">{{ $article->date->format('d.m.Y') }}</time>
                        <h2>{{ $article->name }}</h2>
                        <p>{{ $article->short_desc ?? \Illuminate\Support\Str::limit($article->description, 150) }}</p>
                        <a class="text-link" href="{{ route('galery', ['article' => $article]) }}">Подробнее →</a>
                        <a class="comment-count" href="{{ route('articles.show', $article) }}#comments">Комментарии: {{ $article->comments_count }}</a>
                        @include('articles.actions')
                    </div>
                </article>
            @empty
                <p>Пока нет опубликованных статей.</p>
            @endforelse
        </div>
        {{ $articles->links('pagination.site') }}
    </section>
@endsection
