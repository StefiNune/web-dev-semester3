@extends('layouts.app')

@section('title', 'Создать статью')

@section('content')
    <section class="page-card article-editor">
        <a class="text-link" href="{{ route('home') }}">← Все новости</a>
        <h1>Создать статью</h1>
        <form class="article-form" method="POST" action="{{ route('articles.store') }}">
            @csrf
            @include('articles.fields')
            <button type="submit" class="button">Создать статью</button>
        </form>
    </section>
@endsection
