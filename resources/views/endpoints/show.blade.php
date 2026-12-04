@extends('layouts.app')
@section('title', $endpoint['name'])
@section('content')
<div class="crumbs">
    <a href="{{ route('dashboard') }}">Dashboard</a>
    @if ($area) / <a href="{{ route('areas.show', $area['key']) }}">{{ $area['title'] }}</a>@endif
</div>
<h1>{{ $endpoint['name'] }}</h1>
<p class="url big">@include('partials.method', ['method' => $endpoint['method']]) <span class="muted">{{ $baseUrl ?: '(base URL not set)' }}</span>{{ $endpoint['path'] }}</p>
@if ($endpoint['description'])<p class="lead">{{ $endpoint['description'] }}</p>@endif
@if ($endpoint['unverified'])
    <div class="flash warn">This endpoint is not in the published AfyaConnect Postman documentation. The path and body are a starting point: confirm them with DHA and edit them below before sending.</div>
@endif

@if ($run)
    @include('partials.result', ['run' => $run])
@endif

<form method="post" action="{{ route('endpoints.send', $endpoint['key']) }}" enctype="multipart/form-data" class="card">
    @csrf
    <h2>Request</h2>

    @if ($endpoint['key'] === 'auth.token')
        <p>Posts <code>client_id</code> and <code>client_secret</code> from <code>.env</code> as a form to <code>{{ config('hie.token_path') }}</code>. The token is cached and used for every other test until it expires.</p>
    @else
        <label class="field">
            <span>Path @if ($endpoint['auth'] === 'none')<span class="muted">(no token needed)</span>@endif</span>
            <input name="path" value="{{ old('path', $endpoint['path']) }}" class="mono">
        </label>

        @if ($pathParams)
            <fieldset><legend>Path values</legend>
                @foreach ($pathParams as $p)
                    <label class="field"><span>:{{ $p }}</span><input name="path_params[{{ $p }}]" value="{{ old('path_params.'.$p, $defaults['path_params'][$p] ?? '') }}" class="mono"></label>
                @endforeach
            </fieldset>
        @endif

        @if ($endpoint['query'])
            <fieldset><legend>Query parameters</legend>
                @foreach ($defaults['query'] as $q => $v)
                    <label class="field"><span>{{ $q }}</span>
                        <input name="query[{{ $q }}]" value="{{ old('query.'.$q, $v) }}" class="mono" @isset($endpoint['options'][$q]) list="opt-{{ $loop->index }}" @endisset>
                        @isset($endpoint['options'][$q])
                            <datalist id="opt-{{ $loop->index }}">@foreach ($endpoint['options'][$q] as $o)<option value="{{ $o }}">@endforeach</datalist>
                            <small class="muted">Options: {{ implode(', ', $endpoint['options'][$q]) }}</small>
                        @endisset
                    </label>
                @endforeach
            </fieldset>
        @endif

        @if ($endpoint['headers'])
            <fieldset><legend>Headers</legend>
                @foreach ($defaults['headers'] as $h => $v)
                    <label class="field"><span>{{ $h }}</span><input name="headers[{{ $h }}]" value="{{ old('headers.'.$h, $v) }}" class="mono"></label>
                @endforeach
            </fieldset>
        @endif

        @if ($endpoint['body_type'] !== 'none')
            <label class="field">
                <span>Body ({{ $endpoint['body_type'] === 'json' ? 'JSON' : ($endpoint['body_type'] === 'multipart' ? 'multipart fields, as a JSON object' : 'form fields, as a JSON object') }})</span>
                <textarea name="body" rows="{{ min(30, max(6, substr_count($defaults['body'], "\n") + 2)) }}" class="mono">{{ old('body', $defaults['body']) }}</textarea>
                @foreach ($endpoint['options'] as $field => $choices)
                    @unless (array_key_exists($field, $endpoint['query']))
                        <small class="muted">{{ $field }}: {{ implode(', ', $choices) }}</small>
                    @endunless
                @endforeach
                @if ($endpoint['body_type'] === 'multipart')<small class="muted">Nested values (lists and objects) are sent as JSON strings, as the HIE expects.</small>@endif
            </label>
        @endif

        @if ($endpoint['files'])
            <fieldset><legend>Files</legend>
                @foreach ($endpoint['files'] as $f)
                    <label class="field"><span>{{ $f }}</span><input type="file" name="files[{{ $f }}]"></label>
                @endforeach
            </fieldset>
        @endif

        <details>
            <summary>More: extra query parameters and headers</summary>
            <label class="field"><span>Extra query parameters (one <code>key=value</code> per line)</span><textarea name="extra_query" rows="3" class="mono">{{ old('extra_query') }}</textarea></label>
            <label class="field"><span>Extra headers (one <code>Name: value</code> per line)</span><textarea name="extra_headers" rows="3" class="mono">{{ old('extra_headers') }}</textarea></label>
        </details>
        <p class="muted small">You can use <code>@{{variable}}</code> placeholders anywhere; they are filled from the <a href="{{ route('variables') }}">Variables</a> page when you send.</p>
    @endif

    <label class="field"><span>Notes for this run (optional)</span><input name="notes" value="{{ old('notes') }}" placeholder="e.g. Testing Birth Certificate lookup"></label>
    <button class="btn">Send request</button>
</form>

@if ($recent->isNotEmpty())
<section class="card">
    <h2>Previous runs of this test</h2>
    @include('partials.runs-table', ['runs' => $recent])
</section>
@endif
@endsection
