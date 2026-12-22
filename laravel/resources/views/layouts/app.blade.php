<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div id="app"></div>
    <header class="site-header">
        <div class="container header-content">
            <a class="brand" href="{{ route('home') }}">Веб-практика<span>.</span></a>
            <nav aria-label="Основное меню">
                <a href="{{ route('home') }}" @class(['active' => request()->routeIs('home')]) @if(request()->routeIs('home')) aria-current="page" @endif>Главная</a>
                <a href="{{ route('about') }}" @class(['active' => request()->routeIs('about')]) @if(request()->routeIs('about')) aria-current="page" @endif>О нас</a>
                <a href="{{ route('contacts') }}" @class(['active' => request()->routeIs('contacts')]) @if(request()->routeIs('contacts')) aria-current="page" @endif>Контакты</a>
                @auth
                    @can('create', \App\Models\Article::class)
                        <a href="{{ route('articles.create') }}" @class(['active' => request()->routeIs('articles.create')])>Создать новость</a>
                    @endcan
                    @can('moderate')
                        <a href="{{ route('moderation.index') }}" @class(['active' => request()->routeIs('moderation.*')])>Модерация</a>
                    @endcan
                    @if (auth()->user()->hasRole(\App\Models\Role::READER))
                        @include('layouts.notifications', [
                            'notices' => auth()->user()->unreadNotifications()
                                ->where('type', \App\Notifications\ArticlePublished::class)->get(),
                        ])
                    @endif
                    <span class="account-name">{{ auth()->user()->name }} · {{ auth()->user()->role?->name ?? 'Без роли' }}</span>
                    <form class="logout-form" method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="logout-button" type="submit">Выйти</button>
                    </form>
                @else
                    <a href="{{ route('signin') }}" @class(['active' => request()->routeIs('signin')])>Регистрация</a>
                    <a href="{{ route('login') }}" @class(['active' => request()->routeIs('login')])>Войти</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="container main-content">
        <div class="main-inner">
            @if (session('status') && ! session('comment_status'))
                <div class="status-message" role="status">{{ session('status') }}</div>
            @endif
            @yield('content')
        </div>
    </main>

    <footer class="site-footer">
        <div class="container footer-content">
            <span>Акобян Нуне Акобовна</span>
            <span>Группа 251-321</span>
        </div>
    </footer>
</body>
</html>
