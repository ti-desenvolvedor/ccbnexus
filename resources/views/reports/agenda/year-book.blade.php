@php
    $art = $art ?? \App\Services\Agenda\AgendaReportScreen::artwork(true);
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <style>
        @include('reports.agenda.partials.year-book-styles')
        .cover-hero h1 span { margin-top: 8mm; }
    </style>
</head>
<body>
@include('reports.agenda.partials.year-book-pages')
</body>
</html>
