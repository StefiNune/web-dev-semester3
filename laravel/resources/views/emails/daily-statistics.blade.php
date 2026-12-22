<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Статистика сайта за {{ $date }}</title>
</head>
<body style="margin:0;padding:24px 12px;background:#eff3f8;color:#182c44;font:16px/1.6 Arial,sans-serif">
    <div style="max-width:520px;margin:auto;padding:28px;background:#fff;border-top:4px solid #196b75">
        <p style="margin:0;color:#196b75">{{ config('app.name') }}</p>
        <h1 style="font-size:23px;margin:12px 0 20px">Статистика сайта за {{ $date }}</h1>
        <table style="width:100%;border-collapse:collapse">
            <tr style="background:#edf6f6">
                <th scope="row" style="text-align:left;padding:12px">Просмотры новостей</th>
                <td style="text-align:right;padding:12px">{{ $articleViews }}</td>
            </tr>
            <tr>
                <th scope="row" style="text-align:left;padding:12px">Новые комментарии</th>
                <td style="text-align:right;padding:12px">{{ $commentsCount }}</td>
            </tr>
        </table>
        <p style="font-size:13px;color:#52637a">Данные с начала дня по {{ now()->format('H:i') }} ({{ config('app.timezone') }}). Учтены повторные просмотры и комментарии всех статусов.</p>
    </div>
</body>
</html>
