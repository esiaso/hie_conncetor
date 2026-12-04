<?php

namespace App\Http\Controllers;

use App\Models\TestRun;
use App\Services\Hie\EndpointCatalog;
use App\Services\Hie\HieClient;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(
        private EndpointCatalog $catalog,
        private HieClient $client,
    ) {}

    public function index()
    {
        $latest = $this->latestRuns();

        $areas = collect($this->catalog->areas())->map(function ($area, $key) use ($latest) {
            $endpoints = $area['endpoints'];
            $runs = collect($endpoints)->map(fn ($e) => $latest[$e] ?? null)->filter();

            return $area + [
                'key' => $key,
                'total' => count($endpoints),
                'tested' => $runs->count(),
                'passed' => $runs->where('ok', true)->count(),
                'failed' => $runs->where('ok', false)->count(),
            ];
        });

        return view('dashboard', [
            'areas' => $areas,
            'configured' => $this->client->isConfigured(),
            'missing' => $this->client->missingSettings(),
            'baseUrl' => config('hie.base_url'),
            'token' => $this->client->cachedToken(),
            'recent' => TestRun::query()->latest('id')->limit(10)->get(),
            'scenarios' => $this->catalog->scenarios(),
        ]);
    }

    public function area(string $key)
    {
        $area = $this->catalog->area($key) ?? abort(404);
        $latest = $this->latestRuns();

        $endpoints = collect($area['endpoints'])
            ->map(fn ($k) => $this->catalog->endpoint($k))
            ->filter()
            ->map(fn ($e) => $e + ['last' => $latest[$e['key']] ?? null]);

        return view('area', ['area' => $area, 'endpoints' => $endpoints]);
    }

    /**
     * Latest run per endpoint key.
     */
    public static function latestRuns(): array
    {
        $ids = TestRun::query()->select(DB::raw('MAX(id) as id'))->groupBy('endpoint_key')->pluck('id');

        return TestRun::query()->whereIn('id', $ids)->get()->keyBy('endpoint_key')->all();
    }
}
