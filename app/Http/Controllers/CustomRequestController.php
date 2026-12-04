<?php

namespace App\Http\Controllers;

use App\Models\TestRun;
use App\Services\Hie\HieClient;
use App\Services\Hie\RequestBuilder;
use App\Services\Hie\VariableStore;
use Illuminate\Http\Request;

/**
 * Free-form request to any HIE path, for endpoints not in the catalogue.
 */
class CustomRequestController extends Controller
{
    public function show(Request $request)
    {
        $run = $request->integer('run')
            ? TestRun::query()->where('endpoint_key', 'custom')->find($request->integer('run'))
            : null;

        return view('custom', ['run' => $run, 'old' => $run?->request]);
    }

    public function send(Request $request, RequestBuilder $builder, HieClient $client, VariableStore $variables)
    {
        $request->validate([
            'method' => ['required', 'in:GET,POST,PUT,PATCH,DELETE'],
            'base' => ['required', 'in:hie,terminology,npc'],
            'auth' => ['required', 'in:bearer,none'],
            'path' => ['required', 'string', 'max:2000'],
            'body_type' => ['required', 'in:none,json,form,multipart'],
        ]);

        $endpoint = [
            'key' => 'custom', 'name' => 'Custom request', 'method' => $request->input('method'),
            'path' => $request->input('path'), 'base' => $request->input('base'), 'auth' => $request->input('auth'),
            'body_type' => $request->input('body_type'), 'query' => [], 'headers' => [], 'body' => [],
        ];

        $result = $client->send($builder->build($endpoint, $request));
        $captured = $result['ok'] ? $variables->captureFrom($result['json'], 'custom') : [];

        $run = TestRun::create([
            'endpoint_key' => 'custom',
            'area_key' => null,
            'name' => 'Custom: '.$request->input('method').' '.$request->input('path'),
            'method' => $result['request']['method'],
            'url' => $result['request']['url'],
            'status' => $result['status'],
            'ok' => $result['ok'],
            'duration_ms' => $result['duration_ms'],
            'request' => $result['request'] + ['form' => $request->only(['method', 'base', 'auth', 'path', 'body_type', 'extra_query', 'extra_headers', 'body'])],
            'response_headers' => $result['response_headers'],
            'response_body' => $result['body'],
            'error' => $result['error'],
            'captured' => $captured,
        ]);

        return redirect()->route('custom', ['run' => $run->id])->withFragment('result');
    }
}
