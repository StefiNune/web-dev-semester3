@extends('layouts.app')

@section('title', 'Главная')

@section('content')
    <section class="page-card hero">
        <h1>Добро пожаловать<br>на Веб-практику!</h1>
        <p>Это учебный сайт по серверной веб-разработке на Laravel. Здесь будут публиковаться новости проекта, материалы и результаты практических работ.</p>
        <div class="actions">
            <a class="button" href="{{ route('about') }}">О проекте</a>
            <a class="text-link" href="{{ route('contacts') }}">Контакты →</a>
        </div>
    </section>
@endsection
