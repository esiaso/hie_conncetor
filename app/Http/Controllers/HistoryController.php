<?php

namespace App\Http\Controllers;

use App\Models\TestRun;
use App\Services\Hie\EndpointCatalog;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function index(Request $request, EndpointCatalog $catalog)
    {
        $runs = TestRun::query()
            ->when($request->filled('area'), fn ($q) => $q->where('area_key', $request->input('area')))
            ->when($request->input('result') === 'passed', fn ($q) => $q->where('ok', true))
            ->when($request->input('result') === 'failed', fn ($q) => $q->where('ok', false))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('history', ['runs' => $runs, 'areas' => $catalog->areas()]);
    }

    public function export(Request $request)
    {
        $runs = TestRun::query()->latest('id')->get();

        return response()->streamDownload(function () use ($runs) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'time', 'area', 'endpoint', 'name', 'method', 'url', 'status', 'result', 'duration_ms', 'error', 'notes']);
            foreach ($runs as $r) {
                fputcsv($out, [$r->id, $r->created_at, $r->area_key, $r->endpoint_key, $r->name, $r->method, $r->url, $r->status, $r->ok ? 'PASS' : 'FAIL', $r->duration_ms, $r->error, $r->notes]);
            }
            fclose($out);
        }, 'hie-test-runs-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function clear()
    {
        TestRun::query()->delete();

        return redirect()->route('history')->with('status', 'Test history cleared.');
    }
}
