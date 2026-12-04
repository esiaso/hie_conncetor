<?php

namespace App\Services\Hie;

use Illuminate\Support\Arr;

class EndpointCatalog
{
    public function areas(): array
    {
        return config('hie_endpoints.areas', []);
    }

    public function area(string $key): ?array
    {
        $area = $this->areas()[$key] ?? null;

        return $area ? $area + ['key' => $key] : null;
    }

    public function all(): array
    {
        return config('hie_endpoints.endpoints', []);
    }

    /**
     * Endpoint definition with every optional key filled in.
     */
    public function endpoint(string $key): ?array
    {
        $endpoint = $this->all()[$key] ?? null;

        if ($endpoint === null) {
            return null;
        }

        return array_merge([
            'key' => $key,
            'base' => 'hie',
            'auth' => 'bearer',
            'query' => [],
            'headers' => [],
            'body_type' => 'none',
            'body' => [],
            'files' => [],
            'options' => [],
            'description' => null,
            'unverified' => false,
        ], $endpoint);
    }

    /**
     * Names of the :params in an endpoint path, in order.
     */
    public function pathParams(string $path): array
    {
        preg_match_all('/:([A-Za-z_][A-Za-z0-9_]*)/', $path, $matches);

        return array_values(array_unique($matches[1]));
    }

    public function areaKeyFor(string $endpointKey): ?string
    {
        foreach ($this->areas() as $areaKey => $area) {
            if (in_array($endpointKey, $area['endpoints'] ?? [], true)) {
                return $areaKey;
            }
        }

        return null;
    }

    public function workflow(): array
    {
        return config('hie_endpoints.workflow', []);
    }

    public function scenarios(): array
    {
        return config('hie_endpoints.scenarios', []);
    }

    public function testData(string $key): array
    {
        return Arr::get(config('hie_endpoints.test_data', []), $key, []);
    }
}
