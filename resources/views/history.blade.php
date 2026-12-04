@extends('layouts.app')
@section('title', 'Test history')
@section('content')
<h1>Test history</h1>
<form method="get" class="filters">
    <select name="area"><option value="">All areas</option>
        @foreach ($areas as $k => $a)<option value="{{ $k }}" @selected(request('area') === $k)>{{ $a['title'] }}</option>@endforeach
    </select>
    <select name="result"><option value="">All results</option>
        <option value="passed" @selected(request('result') === 'passed')>Passed</option>
        <option value="failed" @selected(request('result') === 'failed')>Failed</option>
    </select>
    <button class="btn small">Filter</button>
    <a class="btn small secondary" href="{{ route('history.export') }}">Export CSV</a>
</form>
<section class="card">
    @include('partials.runs-table', ['runs' => $runs])
    {{ $runs->links() }}
</section>
<form method="post" action="{{ route('history.clear') }}" onsubmit="return confirm('Delete all test history?')">
    @csrf<button class="btn secondary">Clear history</button>
</form>
@endsection
