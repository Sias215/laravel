<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · 物业管理系统</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body class="min-h-screen bg-gray-50 font-sans text-gray-950 antialiased">
    @yield('body')
    @yield('scripts')
</body>
</html>
