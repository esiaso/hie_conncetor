<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TestRun extends Model
{
    protected $fillable = [
        'endpoint_key', 'area_key', 'name', 'method', 'url', 'status', 'ok',
        'duration_ms', 'request', 'response_headers', 'response_body', 'error',
        'captured', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'ok' => 'boolean',
            'request' => 'array',
            'response_headers' => 'array',
            'captured' => 'array',
        ];
    }

    /**
     * Result for display, in the same shape HieClient::send() returns.
     */
    public function toResult(): array
    {
        $json = json_decode((string) $this->response_body, true);

        return [
            'ok' => $this->ok,
            'status' => $this->status,
            'duration_ms' => $this->duration_ms,
            'request' => $this->request ?? [],
            'response_headers' => $this->response_headers ?? [],
            'body' => (string) $this->response_body,
            'json' => is_array($json) ? $json : null,
            'error' => $this->error,
            'captured' => $this->captured ?? [],
        ];
    }
}
