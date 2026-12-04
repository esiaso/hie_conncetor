@extends('layouts.app')
@section('title', 'Claims & SHR workflow')
@section('content')
<h1>Claims &amp; SHR workflow</h1>
<p class="lead">The sample AfyaConnect claims and Shared Health Record workflow, step by step. Values returned by each step (such as the consent token) are saved and used by the next ones.</p>

<section class="card">
    <h2>Integration scenarios</h2>
    <p class="muted">Pick a scenario to set the intervention code and service type, then run the steps below.</p>
    <div class="scenario-grid">
        @foreach ($scenarios as $key => $s)
            <form method="post" action="{{ route('scenarios.apply', $key) }}" @class(['scenario', 'active' => ($variables['intervention_code'] ?? '') === $s['variables']['intervention_code']])>
                @csrf
                <strong>{{ $s['title'] }}</strong>
                <p class="muted small">{{ $s['description'] }}</p>
                <button class="btn small">Use this scenario</button>
            </form>
        @endforeach
    </div>
    <p class="small">Active: patient <code>{{ $variables['beneficiary_cr_id'] ?? '' }}</code>, intervention <code>{{ $variables['intervention_code'] ?? '' }}</code>, service type <code>{{ $variables['service_type'] ?? '' }}</code>, consent token <code>{{ ($variables['consent_token'] ?? '') ?: 'none yet' }}</code>. <a href="{{ route('variables') }}">Change</a></p>
</section>

<ol class="steps">
@foreach ($steps as $i => $step)
    <li class="card step">
        <div class="step-no">{{ $i + 1 }}</div>
        <div class="step-body">
            <h3>{{ $step['title'] }}</h3>
            <p class="muted">{{ $step['text'] }}</p>
            <ul class="step-endpoints">
                @foreach ($step['endpoints'] as $e)
                    <li><a href="{{ route('endpoints.show', $e['key']) }}">{{ $e['name'] }}</a> @include('partials.badge', ['run' => $e['last']])</li>
                @endforeach
                @if (($step['link'] ?? null) === 'history')
                    <li><a href="{{ route('history') }}">Test history</a></li>
                @endif
            </ul>
        </div>
    </li>
@endforeach
</ol>
@endsection
