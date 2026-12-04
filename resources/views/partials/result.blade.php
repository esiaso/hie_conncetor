@php($r = $run->toResult())
<section class="card result" id="result">
    <div class="result-head">
        <h2>Result</h2>
        <span class="badge {{ $r['ok'] ? 'pass' : 'fail' }} big">{{ $r['ok'] ? 'PASS' : 'FAIL' }}</span>
        <span class="muted">HTTP {{ $r['status'] ?? 'no response' }} · {{ $r['duration_ms'] }} ms · {{ $run->created_at->format('Y-m-d H:i:s') }}</span>
    </div>
    @if ($r['error'])
        <div class="flash bad">{{ $r['error'] }}</div>
    @endif
    @if (! empty($r['captured']))
        <div class="flash ok">Saved from the response:
            @foreach ($r['captured'] as $k => $v)<code>{{ $k }}</code> = <code>{{ \Illuminate\Support\Str::limit($v, 60) }}</code>@if (! $loop->last), @endif @endforeach
        </div>
    @endif
    <div class="grid2">
        <div>
            <h3>Request</h3>
            <pre class="code">{{ $r['request']['method'] ?? '' }} {{ $r['request']['url'] ?? '' }}
@foreach (($r['request']['headers'] ?? []) as $h => $v){{ $h }}: {{ $v }}
@endforeach
@if (! empty($r['request']['body']))

{{ is_string($r['request']['body']) ? $r['request']['body'] : json_encode($r['request']['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}@endif
@if (! empty($r['request']['files']))

Files: {{ implode(', ', $r['request']['files']) }}@endif</pre>
        </div>
        <div>
            <h3>Response body</h3>
            <pre class="code">{{ $r['body'] !== '' ? $r['body'] : '(empty)' }}</pre>
            @if ($r['response_headers'])
                <details><summary>Response headers</summary>
                    <pre class="code">@foreach ($r['response_headers'] as $h => $v){{ $h }}: {{ $v }}
@endforeach</pre>
                </details>
            @endif
        </div>
    </div>
</section>
