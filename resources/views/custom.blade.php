@extends('layouts.app')
@section('title', 'Custom request')
@section('content')
@php($f = $old['form'] ?? [])
<h1>Custom request</h1>
<p class="lead">Send any request to the HIE, for endpoints that are not in the catalogue yet. The bearer token is added for you.</p>

@if ($run)
    @include('partials.result', ['run' => $run])
@endif

<form method="post" action="{{ route('custom.send') }}" enctype="multipart/form-data" class="card">
    @csrf
    <div class="row">
        <label class="field"><span>Method</span>
            <select name="method">@foreach (['GET','POST','PUT','PATCH','DELETE'] as $m)<option @selected(old('method', $f['method'] ?? 'GET') === $m)>{{ $m }}</option>@endforeach</select></label>
        <label class="field"><span>Base URL</span>
            <select name="base">
                <option value="hie" @selected(old('base', $f['base'] ?? 'hie') === 'hie')>HIE ({{ config('hie.base_url') ?: 'not set' }})</option>
                <option value="terminology" @selected(old('base', $f['base'] ?? '') === 'terminology')>Terminology ({{ config('hie.terminology_base_url') ?: 'not set' }})</option>
                <option value="npc" @selected(old('base', $f['base'] ?? '') === 'npc')>NPC ({{ config('hie.npc_base_url') }})</option>
            </select></label>
        <label class="field"><span>Auth</span>
            <select name="auth"><option value="bearer" @selected(old('auth', $f['auth'] ?? 'bearer') === 'bearer')>Bearer token</option><option value="none" @selected(old('auth', $f['auth'] ?? '') === 'none')>None</option></select></label>
        <label class="field"><span>Body type</span>
            <select name="body_type">@foreach (['none','json','form','multipart'] as $b)<option @selected(old('body_type', $f['body_type'] ?? 'none') === $b)>{{ $b }}</option>@endforeach</select></label>
    </div>
    <label class="field"><span>Path (or a full URL)</span><input name="path" class="mono" value="{{ old('path', $f['path'] ?? '/api/v1/') }}"></label>
    <label class="field"><span>Query parameters (one <code>key=value</code> per line)</span><textarea name="extra_query" rows="3" class="mono">{{ old('extra_query', $f['extra_query'] ?? '') }}</textarea></label>
    <label class="field"><span>Headers (one <code>Name: value</code> per line)</span><textarea name="extra_headers" rows="2" class="mono">{{ old('extra_headers', $f['extra_headers'] ?? '') }}</textarea></label>
    <label class="field"><span>Body (JSON)</span><textarea name="body" rows="10" class="mono">{{ old('body', $f['body'] ?? '') }}</textarea></label>
    <label class="field"><span>File (multipart only, sent as <code>file_blob</code>)</span><input type="file" name="files[file_blob]"></label>
    <p class="muted small"><code>@{{variable}}</code> placeholders work here too.</p>
    <button class="btn">Send request</button>
</form>
@endsection
