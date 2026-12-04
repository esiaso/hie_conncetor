@if ($run)
    <span class="badge {{ $run->ok ? 'pass' : 'fail' }}" title="{{ $run->created_at }}">{{ $run->ok ? 'PASS' : 'FAIL' }} {{ $run->status ?? '—' }}</span>
@else
    <span class="badge none">Not run</span>
@endif
