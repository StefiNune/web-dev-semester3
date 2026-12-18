@extends('layouts.app')

@section('title', 'Вход')

@section('content')
    <section class="page-card registration-card">
        <h1>Вход в аккаунт</h1>
        <p class="lead">Войдите, чтобы управлять статьями и комментариями.</p>
        <form class="registration-form" action="{{ route('login.authenticate') }}" method="POST">
            @csrf
            <div class="form-field">
                <label for="email">Электронная почта</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}"
                       autocomplete="email" required maxlength="255"
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email') <span id="email-error" class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="password">Пароль</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required maxlength="72"
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                @error('password') <span id="password-error" class="field-error" role="alert">{{ $message }}</span> @enderror
            </div>
            <button type="submit" class="button">Войти</button>
        </form>
        <p class="auth-alternative">Нет аккаунта? <a class="text-link" href="{{ route('signin') }}">Зарегистрироваться</a></p>
    </section>
@endsection
