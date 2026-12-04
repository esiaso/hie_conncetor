@extends('layouts.app')
@section('title', 'Variables')
@section('content')
<h1>Variables</h1>
<p class="lead">Values for the <code>@{{placeholders}}</code> in the request templates. Some are filled in automatically from responses, for example <code>consent_token</code> after a visit is created and <code>shr_consent_id</code> after an SHR consent request.</p>

<form method="post" action="{{ route('variables.update') }}" class="card">
    @csrf
    <div class="var-grid">
        @foreach ($variables as $k => $v)
            <label class="field"><span>{{ $k }}</span><input name="vars[{{ $k }}]" value="{{ $v }}" class="mono"></label>
        @endforeach
    </div>
    <fieldset><legend>Add a variable</legend>
        <div class="var-grid">
            <label class="field"><span>Name</span><input name="new_key" class="mono" placeholder="my_variable"></label>
            <label class="field"><span>Value</span><input name="new_value" class="mono"></label>
        </div>
    </fieldset>
    <button class="btn">Save variables</button>
</form>

<form method="post" action="{{ route('variables.reset') }}" onsubmit="return confirm('Reset all variables to their defaults?')">
    @csrf
    <button class="btn secondary">Reset to defaults</button>
</form>
@endsection
