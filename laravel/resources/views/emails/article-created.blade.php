<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Новая статья</title>
</head>
<body style="margin:0;padding:24px 12px;background:#eff3f8;color:#182c44;font:16px/1.6 Arial,sans-serif">
    <div style="max-width:540px;margin:auto;padding:28px;background:#fff;border-top:4px solid #185ca8">
        <p style="margin:0;color:#185ca8">{{ config('app.name') }} · Новая статья</p>
        <h1 style="font-size:24px;line-height:1.3;margin:16px 0 4px">{{ $article->name }}</h1>
        <p style="margin:0;color:#52637a">Дата публикации — {{ $article->date->format('d.m.Y') }}</p>
        <p>{{ $article->short_desc ?: Str::limit($article->description, 240) }}</p>
        <a href="{{ route('articles.show', $article) }}" style="display:inline-block;background:#185ca8;color:#fff;text-decoration:none;padding:10px 18px;border-radius:6px">Открыть статью</a>
        <p style="margin:24px 0 0;color:#52637a;font-size:13px">Вы получили это письмо как модератор сайта.</p>
    </div>
</body>
</html>
