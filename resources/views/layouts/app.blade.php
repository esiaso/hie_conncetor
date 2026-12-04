<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · HIE Endpoint Tester</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <a href="{{ route('dashboard') }}" class="brand">HIE Endpoint Tester<small>AfyaConnect sandbox</small></a>
        <nav>
            <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>Dashboard</a>
            <a href="{{ route('workflow') }}" @class(['active' => request()->routeIs('workflow')])>Claims &amp; SHR workflow</a>
            <div class="nav-label">Testing areas</div>
            @foreach (config('hie_endpoints.areas') as $navKey => $navArea)
                <a href="{{ route('areas.show', $navKey) }}" @class(['active' => request()->is('areas/'.$navKey) || (isset($area['key']) && $area['key'] === $navKey)])>{{ $navArea['title'] }}</a>
            @endforeach
            <div class="nav-label">Tools</div>
            <a href="{{ route('test-data') }}" @class(['active' => request()->routeIs('test-data')])>Test patients &amp; doctors</a>
            <a href="{{ route('variables') }}" @class(['active' => request()->routeIs('variables')])>Variables</a>
            <a href="{{ route('custom') }}" @class(['active' => request()->routeIs('custom')])>Custom request</a>
            <a href="{{ route('history') }}" @class(['active' => request()->routeIs('history')])>Test history</a>
        </nav>
    </aside>
    <main class="content">
        @if (session('status'))
            <div class="flash ok">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="flash bad">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif
        @yield('content')
    </main>
</div>
</body>
</html>
