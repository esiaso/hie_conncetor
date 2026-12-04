@if ($runs->isEmpty())
    <p class="muted">No tests have been run yet.</p>
@else
<table class="table">
    <thead><tr><th>Time</th><th>Endpoint</th><th>Request</th><th>Result</th><th>ms</th></tr></thead>
    <tbody>
    @foreach ($runs as $r)
        <tr>
            <td class="nowrap">{{ $r->created_at->format('M j H:i:s') }}</td>
            <td><a href="{{ $r->endpoint_key === 'custom' ? route('custom', ['run' => $r->id]) : route('endpoints.show', ['key' => $r->endpoint_key, 'run' => $r->id]) }}#result">{{ $r->name }}</a>
                @if ($r->notes)<div class="muted small">{{ $r->notes }}</div>@endif</td>
            <td class="url">@include('partials.method', ['method' => $r->method]) {{ \Illuminate\Support\Str::limit($r->url, 90) }}</td>
            <td>@include('partials.badge', ['run' => $r])</td>
            <td>{{ $r->duration_ms }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif
