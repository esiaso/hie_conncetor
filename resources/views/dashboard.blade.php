@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<h1>HIE testing dashboard</h1>
<p class="lead">Test each AfyaConnect HIE testing area against the sandbox. Every call is logged with its request, response and PASS/FAIL result.</p>

<section class="card">
    <h2>AfyaConnect IL access</h2>
    @if ($configured)
        <p>Base URL: <code>{{ $baseUrl }}</code></p>
        @if ($token)
            <p><span class="badge pass">Token cached</span> valid until {{ \Illuminate\Support\Carbon::createFromTimestamp($token['expires_at'])->toDateTimeString() }}</p>
        @else
            <p><span class="badge none">No token yet</span> A token is fetched automatically on the first call.</p>
        @endif
        <form method="post" action="{{ route('endpoints.send', 'auth.token') }}">@csrf
            <button class="btn">Test credentials: request a new token</button>
        </form>
    @else
        <div class="flash bad">
            Sandbox credentials are not set. Add these to <code>.env</code> and reload:
            @foreach ($missing as $m)<code>{{ $m }}</code> @endforeach
        </div>
        <p class="muted">Copy <code>.env.example</code> to <code>.env</code> if you have not yet. Credentials are read only from <code>.env</code> and are never stored in the database or shown in full.</p>
    @endif
</section>

<div class="area-grid">
    @foreach ($areas as $a)
        <a class="card area-card" href="{{ route('areas.show', $a['key']) }}">
            <h3>{{ $a['title'] }}</h3>
            <p class="muted">{{ $a['description'] }}</p>
            <div class="progress"><span class="p-pass" style="width: {{ $a['total'] ? $a['passed'] / $a['total'] * 100 : 0 }}%"></span><span class="p-fail" style="width: {{ $a['total'] ? $a['failed'] / $a['total'] * 100 : 0 }}%"></span></div>
            <div class="stats"><span>{{ $a['passed'] }} passed</span><span>{{ $a['failed'] }} failed</span><span>{{ $a['total'] - $a['tested'] }} not run</span></div>
        </a>
    @endforeach
    <a class="card area-card" href="{{ route('workflow') }}">
        <h3>Integration Scenarios</h3>
        <p class="muted">@foreach ($scenarios as $s){{ $s['title'] }}@if (! $loop->last), @endif @endforeach</p>
        <div class="stats"><span>Run through the 15-step claims and SHR workflow</span></div>
    </a>
</div>

<section class="card">
    <h2>Recent runs</h2>
    @include('partials.runs-table', ['runs' => $recent])
    <p><a href="{{ route('history') }}">All test history</a></p>
</section>
@endsection
