@extends('layouts.app')
@section('title', $area['title'])
@section('content')
<h1>{{ $area['title'] }}</h1>
<p class="lead">{{ $area['description'] }}</p>

<section class="card">
    <h2>Tests covered</h2>
    <ul class="checks">
        @foreach ($area['tests'] as $t)<li>{{ $t }}</li>@endforeach
    </ul>
</section>

<section class="card">
    <h2>Endpoints</h2>
    <table class="table">
        <thead><tr><th>Test</th><th>Request</th><th>Last result</th></tr></thead>
        <tbody>
        @foreach ($endpoints as $e)
            <tr>
                <td><a href="{{ route('endpoints.show', $e['key']) }}">{{ $e['name'] }}</a>
                    @if ($e['unverified'])<span class="badge warn" title="Not in the published Postman docs">confirm path</span>@endif</td>
                <td class="url">@include('partials.method', ['method' => $e['method']]) {{ $e['path'] }}</td>
                <td>@include('partials.badge', ['run' => $e['last']])</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</section>
@endsection
