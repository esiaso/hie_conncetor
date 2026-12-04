<?php

namespace App\Services\Hie;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Turns a submitted test form into a request HieClient can send.
 */
class RequestBuilder
{
    public function __construct(
        private EndpointCatalog $catalog,
        private VariableStore $variables,
    ) {}

    public function build(array $endpoint, Request $request): array
    {
        $vars = $this->variables->all();
        $sub = fn ($v) => $this->variables->substitute($v, $vars);

        // Path params
        $path = $request->input('path', $endpoint['path']);
        foreach ((array) $request->input('path_params', []) as $name => $value) {
            $value = trim((string) $sub($value));
            if ($value === '') {
                throw ValidationException::withMessages(["path_params.$name" => "Fill in the :$name path value."]);
            }
            $path = str_replace(':'.$name, rawurlencode($value), $path);
        }

        // Query
        $query = [];
        foreach ((array) $request->input('query', []) as $name => $value) {
            $query[$name] = trim((string) $sub($value));
        }
        foreach ($this->parseLines((string) $request->input('extra_query'), '=') as $name => $value) {
            $query[$name] = (string) $sub($value);
        }

        // Headers
        $headers = [];
        foreach ((array) $request->input('headers', []) as $name => $value) {
            $headers[$name] = trim((string) $sub($value));
        }
        foreach ($this->parseLines((string) $request->input('extra_headers'), ':') as $name => $value) {
            $headers[$name] = (string) $sub($value);
        }

        // Body
        $bodyType = $request->input('body_type', $endpoint['body_type']);
        $body = null;
        if ($bodyType !== 'none') {
            $raw = (string) $sub((string) $request->input('body', ''));
            if (trim($raw) === '') {
                $body = [];
            } else {
                $decoded = json_decode($raw, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw ValidationException::withMessages(['body' => 'The body is not valid JSON: '.json_last_error_msg()]);
                }
                $body = $decoded;
            }
            if ($bodyType !== 'json' && ! is_array($body)) {
                throw ValidationException::withMessages(['body' => 'For form and multipart requests the body must be a JSON object of fields.']);
            }
        }

        $files = array_filter((array) $request->file('files', []));

        return [
            'method' => strtoupper($request->input('method', $endpoint['method'])),
            'base' => $request->input('base', $endpoint['base']),
            'auth' => $request->input('auth', $endpoint['auth']),
            'path' => $path,
            'query' => $query,
            'headers' => $headers,
            'body_type' => $bodyType,
            'body' => $body,
            'files' => $files,
        ];
    }

    /**
     * Values for pre-filling the form, with placeholders resolved.
     */
    public function formDefaults(array $endpoint): array
    {
        $vars = $this->variables->all();
        $sub = fn ($v) => $this->variables->substitute($v, $vars);

        $pathParams = [];
        foreach ($this->catalog->pathParams($endpoint['path']) as $name) {
            $pathParams[$name] = $vars[$name] ?? '';
        }

        $body = '';
        if ($endpoint['body_type'] !== 'none') {
            $body = json_encode($sub($endpoint['body'] ?: new \stdClass), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        return [
            'path_params' => $pathParams,
            'query' => array_map($sub, $endpoint['query']),
            'headers' => array_map($sub, $endpoint['headers']),
            'body' => $body,
        ];
    }

    private function parseLines(string $text, string $separator): array
    {
        $out = [];
        foreach (preg_split('/\r?\n/', $text) as $line) {
            if (trim($line) === '' || ! str_contains($line, $separator)) {
                continue;
            }
            [$k, $v] = explode($separator, $line, 2);
            $out[trim($k)] = trim($v);
        }

        return $out;
    }
}
