<?php

namespace App\Services\Hie;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Thin client for the AfyaConnect HIE middleware.
 *
 * Gets and caches the bearer token from /tenants/token and sends test
 * requests, returning everything the UI needs to show what happened.
 */
class HieClient
{
    public const TOKEN_CACHE_KEY = 'hie.access_token';

    public function isConfigured(): bool
    {
        return filled(config('hie.base_url'))
            && filled(config('hie.client_id'))
            && filled(config('hie.client_secret'));
    }

    public function missingSettings(): array
    {
        return collect([
            'HIE_BASE_URL' => config('hie.base_url'),
            'HIE_CLIENT_ID' => config('hie.client_id'),
            'HIE_CLIENT_SECRET' => config('hie.client_secret'),
        ])->filter(fn ($v) => blank($v))->keys()->all();
    }

    public function baseUrlFor(string $base): string
    {
        return match ($base) {
            'terminology' => (string) config('hie.terminology_base_url'),
            'npc' => (string) config('hie.npc_base_url'),
            default => (string) config('hie.base_url'),
        };
    }

    /**
     * Cached token details: access_token, expires_at (unix), token_type.
     */
    public function cachedToken(): ?array
    {
        return Cache::get(self::TOKEN_CACHE_KEY);
    }

    public function forgetToken(): void
    {
        Cache::forget(self::TOKEN_CACHE_KEY);
    }

    public function token(bool $force = false): string
    {
        if (! $force && ($cached = $this->cachedToken()) && ($cached['expires_at'] ?? 0) > time()) {
            return $cached['access_token'];
        }

        $result = $this->requestToken();

        if (! $result['ok']) {
            throw new RuntimeException('Could not get an HIE access token (HTTP '.($result['status'] ?? 'no response').'): '.($result['error'] ?? mb_strimwidth((string) $result['body'], 0, 300, '...')));
        }

        return $this->cachedToken()['access_token'];
    }

    /**
     * Calls the token endpoint and caches the token on success.
     */
    public function requestToken(): array
    {
        if ($missing = $this->missingSettings()) {
            return $this->failure('Missing settings in .env: '.implode(', ', $missing), [
                'method' => 'POST',
                'url' => config('hie.base_url').config('hie.token_path'),
            ]);
        }

        $url = config('hie.base_url').config('hie.token_path');
        $display = [
            'method' => 'POST',
            'url' => $url,
            'headers' => ['Content-Type' => 'application/x-www-form-urlencoded', 'Accept' => 'application/json'],
            'body_type' => 'form',
            'body' => ['client_id' => config('hie.client_id'), 'client_secret' => '********'],
        ];

        $started = microtime(true);

        try {
            $response = $this->http()->asForm()->post($url, [
                'client_id' => config('hie.client_id'),
                'client_secret' => config('hie.client_secret'),
            ]);
        } catch (Throwable $e) {
            return $this->failure($e->getMessage(), $display, $started);
        }

        $result = $this->result($response, $display, $started);
        $json = $result['json'];
        $token = is_array($json) ? ($json['access_token'] ?? data_get($json, 'data.access_token')) : null;

        if ($result['ok'] && $token) {
            $expiresIn = (int) ($json['expires_in'] ?? data_get($json, 'data.expires_in') ?? 1800);
            Cache::put(self::TOKEN_CACHE_KEY, [
                'access_token' => $token,
                'token_type' => $json['token_type'] ?? 'Bearer',
                'expires_at' => time() + max(60, $expiresIn - (int) config('hie.token_leeway', 60)),
            ], max(60, $expiresIn));
        } elseif ($result['ok']) {
            $result['ok'] = false;
            $result['error'] = 'The token response did not contain an access_token.';
        }

        // Never show the token in full.
        if (is_array($json) && isset($json['access_token'])) {
            $json['access_token'] = $this->mask($json['access_token']);
            $result['json'] = $json;
            $result['body'] = json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }

        return $result;
    }

    /**
     * Send a prepared request.
     *
     * @param  array{method:string, base?:string, path:string, auth?:string, query?:array, headers?:array, body_type?:string, body?:mixed, files?:array<string,UploadedFile>}  $request
     */
    public function send(array $request): array
    {
        $method = strtoupper($request['method']);
        $url = preg_match('#^https?://#i', $request['path'])
            ? $request['path']
            : rtrim($this->baseUrlFor($request['base'] ?? 'hie'), '/').'/'.ltrim($request['path'], '/');
        $query = array_filter($request['query'] ?? [], fn ($v) => $v !== null && $v !== '');
        $headers = array_filter($request['headers'] ?? [], fn ($v) => $v !== null && $v !== '');
        $bodyType = $request['body_type'] ?? 'none';
        $body = $request['body'] ?? null;
        $files = $request['files'] ?? [];

        $display = [
            'method' => $method,
            'url' => $url.($query ? '?'.http_build_query($query) : ''),
            'headers' => $headers + ['Accept' => 'application/json'],
            'body_type' => $bodyType,
            'body' => $body,
            'files' => array_map(fn (UploadedFile $f) => $f->getClientOriginalName().' ('.$f->getSize().' bytes)', $files),
        ];

        $started = microtime(true);

        if (! preg_match('#^https?://#i', $url)) {
            return $this->failure('No base URL is set for this endpoint. Check HIE_BASE_URL in .env.', $display, $started);
        }

        try {
            $http = $this->http()->withHeaders($headers);

            if (($request['auth'] ?? 'bearer') === 'bearer') {
                $http = $http->withToken($this->token());
                $display['headers']['Authorization'] = 'Bearer '.$this->mask($this->cachedToken()['access_token'] ?? '');
            }

            $response = $this->dispatch($http, $method, $url, $query, $bodyType, $body, $files);

            // A token can be revoked before it expires: retry once with a new one.
            if ($response->status() === 401 && ($request['auth'] ?? 'bearer') === 'bearer') {
                $http = $this->http()->withHeaders($headers)->withToken($this->token(force: true));
                $response = $this->dispatch($http, $method, $url, $query, $bodyType, $body, $files);
            }
        } catch (ConnectionException $e) {
            return $this->failure('Connection failed: '.$e->getMessage(), $display, $started);
        } catch (Throwable $e) {
            return $this->failure($e->getMessage(), $display, $started);
        }

        return $this->result($response, $display, $started);
    }

    private function dispatch(PendingRequest $http, string $method, string $url, array $query, string $bodyType, mixed $body, array $files): Response
    {
        if ($query) {
            $http = $http->withQueryParameters($query);
        }

        switch ($bodyType) {
            case 'json':
                $payload = is_string($body) ? $body : json_encode($body ?? new \stdClass, JSON_UNESCAPED_SLASHES);

                return $http->withBody($payload, 'application/json')->send($method, $url);

            case 'form':
                return $http->asForm()->send($method, $url, ['form_params' => $this->flatten((array) $body)]);

            case 'multipart':
                $http = $http->asMultipart();
                foreach ($files as $field => $file) {
                    $http = $http->attach($field, fopen($file->getRealPath(), 'r'), $file->getClientOriginalName());
                }
                $parts = [];
                foreach ($this->flatten((array) $body) as $name => $value) {
                    $parts[] = ['name' => $name, 'contents' => $value];
                }

                return $http->send($method, $url, ['multipart' => $parts]);

            default:
                return $http->send($method, $url);
        }
    }

    /**
     * Form and multipart fields are flat strings; nested values are sent as
     * JSON, which is what the HIE expects (e.g. "items", "attachments").
     */
    private function flatten(array $body): array
    {
        $out = [];
        foreach ($body as $key => $value) {
            $out[$key] = match (true) {
                is_array($value) => json_encode($value, JSON_UNESCAPED_SLASHES),
                is_bool($value) => $value ? 'true' : 'false',
                $value === null => '',
                default => (string) $value,
            };
        }

        return $out;
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()
            ->timeout((int) config('hie.timeout', 60))
            ->withOptions(['verify' => (bool) config('hie.verify_ssl', true)]);
    }

    private function result(Response $response, array $display, float $started): array
    {
        $body = $response->body();
        $json = json_decode($body, true);

        return [
            'ok' => $response->successful(),
            'status' => $response->status(),
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'request' => $display,
            'response_headers' => collect($response->headers())->map(fn ($v) => implode(', ', (array) $v))->all(),
            'body' => is_array($json) ? json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : $body,
            'json' => is_array($json) ? $json : null,
            'error' => $response->successful() ? null : 'HTTP '.$response->status().' '.$response->reason(),
        ];
    }

    private function failure(string $message, array $display, ?float $started = null): array
    {
        return [
            'ok' => false,
            'status' => null,
            'duration_ms' => $started ? (int) round((microtime(true) - $started) * 1000) : 0,
            'request' => $display,
            'response_headers' => [],
            'body' => '',
            'json' => null,
            'error' => $message,
        ];
    }

    public function mask(?string $secret): string
    {
        $secret = (string) $secret;

        return strlen($secret) <= 12 ? str_repeat('*', strlen($secret)) : substr($secret, 0, 6).'...'.substr($secret, -4);
    }
}
