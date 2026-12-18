@extends('layouts.app')

@section('title', 'Регистрация')

@section('content')
    <section class="page-card registration-card">
        <h1>Регистрация</h1>
        <p class="lead">Заполните данные для регистрации.</p>

        <form class="registration-form" action="{{ route('signin.registration') }}" method="POST">
            @csrf

            <div class="form-field">
                <label for="name">Имя</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}"
                       autocomplete="name" required maxlength="255"
                       @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name')
                    <span id="name-error" class="field-error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-field">
                <label for="email">Электронная почта</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}"
                       autocomplete="email" required maxlength="255"
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')
                    <span id="email-error" class="field-error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-field">
                <label for="password">Пароль</label>
                <input id="password" name="password" type="password"
                       autocomplete="new-password" required minlength="8" maxlength="72"
                       aria-describedby="password-hint{{ $errors->has('password') ? ' password-error' : '' }}"
                       @error('password') aria-invalid="true" @enderror>
                <span id="password-hint" class="field-hint">Не менее 8 символов.</span>
                @error('password')
                    <span id="password-error" class="field-error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit" class="button">Зарегистрироваться</button>
        </form>
        <p class="auth-alternative">Уже есть аккаунт? <a class="text-link" href="{{ route('login') }}">Войти</a></p>
    </section>
@endsection
