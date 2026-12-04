<?php

namespace App\Http\Controllers;

use App\Models\TestRun;
use App\Services\Hie\EndpointCatalog;
use App\Services\Hie\HieClient;
use App\Services\Hie\RequestBuilder;
use App\Services\Hie\VariableStore;
use Illuminate\Http\Request;

class EndpointController extends Controller
{
    public function __construct(
        private EndpointCatalog $catalog,
        private HieClient $client,
        private RequestBuilder $builder,
        private VariableStore $variables,
    ) {}

    public function show(Request $request, string $key)
    {
        $endpoint = $this->catalog->endpoint($key) ?? abort(404);
        $areaKey = $this->catalog->areaKeyFor($key);

        $run = $request->integer('run')
            ? TestRun::query()->where('endpoint_key', $key)->find($request->integer('run'))
            : null;

        return view('endpoints.show', [
            'endpoint' => $endpoint,
            'area' => $areaKey ? $this->catalog->area($areaKey) : null,
            'defaults' => $this->builder->formDefaults($endpoint),
            'pathParams' => $this->catalog->pathParams($endpoint['path']),
            'baseUrl' => $this->client->baseUrlFor($endpoint['base']),
            'run' => $run,
            'recent' => TestRun::query()->where('endpoint_key', $key)->latest('id')->limit(10)->get(),
        ]);
    }

    public function send(Request $request, string $key)
    {
        $endpoint = $this->catalog->endpoint($key) ?? abort(404);

        if ($key === 'auth.token') {
            $this->client->forgetToken();
            $result = $this->client->requestToken();
        } else {
            $prepared = $this->builder->build($endpoint, $request);
            $result = $this->client->send($prepared);
        }

        $captured = $result['ok'] ? $this->variables->captureFrom($result['json'], $key) : [];

        $run = TestRun::create([
            'endpoint_key' => $key,
            'area_key' => $this->catalog->areaKeyFor($key),
            'name' => $endpoint['name'],
            'method' => $result['request']['method'] ?? $endpoint['method'],
            'url' => $result['request']['url'] ?? $endpoint['path'],
            'status' => $result['status'],
            'ok' => $result['ok'],
            'duration_ms' => $result['duration_ms'],
            'request' => $result['request'],
            'response_headers' => $result['response_headers'],
            'response_body' => $result['body'],
            'error' => $result['error'],
            'captured' => $captured,
            'notes' => $request->input('notes'),
        ]);

        return redirect()->route('endpoints.show', ['key' => $key, 'run' => $run->id])->withFragment('result');
    }
}
