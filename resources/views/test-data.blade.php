@extends('layouts.app')
@section('title', 'Test patients & doctors')
@section('content')
<h1>Test patients &amp; doctors</h1>
<p class="lead">Test data from the HIE testing areas document. Click <strong>Use</strong> to make a patient or doctor the active one for every test.</p>

<section class="card">
    <h2>Test patients</h2>
    <table class="table">
        <thead><tr><th>Name</th><th>Gender</th><th>ID type</th><th>ID number</th><th>CR ID</th><th>Schemes</th><th></th></tr></thead>
        <tbody>
        @foreach ($patients as $i => $p)
            <tr @class(['active-row' => ($variables['beneficiary_cr_id'] ?? '') === $p['cr_id']])>
                <td>{{ $p['name'] }}</td><td>{{ $p['gender'] }}</td><td>{{ $p['id_type'] }}</td>
                <td class="mono">{{ $p['id'] }}</td><td class="mono">{{ $p['cr_id'] }}</td><td>{{ $p['schemes'] }}</td>
                <td><form method="post" action="{{ route('test-data.use') }}">@csrf<input type="hidden" name="type" value="patient"><input type="hidden" name="index" value="{{ $i }}"><button class="btn small">Use</button></form></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</section>

<section class="card">
    <h2>Test doctors</h2>
    <table class="table">
        <thead><tr><th>National ID</th><th>HIE ID (PUID)</th><th>Registration no.</th><th>Regulator</th><th></th></tr></thead>
        <tbody>
        @foreach ($doctors as $i => $d)
            <tr @class(['active-row' => ($variables['practitioner_id_number'] ?? '') === $d['national_id']])>
                <td class="mono">{{ $d['national_id'] }}</td><td class="mono">{{ $d['puid'] }}</td><td class="mono">{{ $d['registration'] }}</td><td>{{ $d['regulator'] }}</td>
                <td><form method="post" action="{{ route('test-data.use') }}">@csrf<input type="hidden" name="type" value="doctor"><input type="hidden" name="index" value="{{ $i }}"><button class="btn small">Use</button></form></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</section>
@endsection
