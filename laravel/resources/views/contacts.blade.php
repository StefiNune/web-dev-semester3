@extends('layouts.app')

@section('title', 'Контакты')

@section('content')
    <section class="page-card">
        <h1>Контакты</h1>
        <p class="lead">Информация об учебном проекте и его авторе.</p>
        <dl class="contact-list">
            @foreach ($contacts as $contact)
                <div class="contact-item">
                    <dt>{{ $contact['label'] }}</dt>
                    <dd>{{ $contact['value'] }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="note">Адрес электронной почты приведён в качестве учебного примера.</p>
    </section>
@endsection
