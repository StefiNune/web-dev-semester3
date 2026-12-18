@extends('layouts.app')

@section('title', 'Доступ запрещён')

@section('content')
    <section class="page-card">
        <h1>Доступ запрещён</h1>
        <p>{{ $exception->getMessage() ?: 'У вас недостаточно прав для этого действия.' }}</p>
        <a class="button" href="{{ route('home') }}">Вернуться к новостям</a>
    </section>
@endsection
