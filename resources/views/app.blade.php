<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title inertia>{{ config('app.name', 'StudyFlow') }}</title>
    <meta name="description" content="StudyFlow — calm, silent study libraries and reading rooms across India. Your own seat, locker, desk light and charging port, by the day, week or month.">
    <meta property="og:title" content="StudyFlow — Study Library & Reading Rooms">
    <meta property="og:description" content="Complete silence, AC, drinking water, locker and charging at every seat. Day, week and monthly plans, morning to 24 hours.">
    <meta property="og:type" content="website">
    <meta name="theme-color" content="#14532d">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='22' fill='%2314532d'/%3E%3Ctext x='50' y='68' font-size='54' text-anchor='middle' fill='%23fef3c7' font-family='Georgia,serif' font-weight='bold'%3ES%3C/text%3E%3C/svg%3E">
    @routes
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.tsx'])
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
