<?php

namespace App\Services\Hie;

use App\Models\HieVariable;

/**
 * Values for the {{placeholders}} used in request templates.
 *
 * Defaults come from config/hie.php; anything saved from the Variables page
 * or captured from a response is stored in the hie_variables table.
 */
class VariableStore
{
    public function all(): array
    {
        $saved = HieVariable::query()->pluck('value', 'key')->map(fn ($v) => (string) $v)->all();

        return array_merge(config('hie.default_variables', []), $saved);
    }

    public function get(string $key, string $default = ''): string
    {
        return $this->all()[$key] ?? $default;
    }

    public function put(string $key, ?string $value): void
    {
        HieVariable::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
    }

    public function putMany(array $values): void
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && $key !== '') {
                $this->put($key, is_scalar($value) || $value === null ? (string) $value : json_encode($value));
            }
        }
    }

    public function reset(): void
    {
        HieVariable::query()->delete();
    }

    /**
     * Replace {{name}} placeholders in a string, or recursively in an array.
     * Unknown placeholders are left as they are so the tester can spot them.
     */
    public function substitute(mixed $value, ?array $vars = null): mixed
    {
        $vars ??= $this->all();

        if (is_array($value)) {
            return array_map(fn ($item) => $this->substitute($item, $vars), $value);
        }

        if (! is_string($value)) {
            return $value;
        }

        return preg_replace_callback('/\{\{\s*([A-Za-z0-9_\-]+)\s*\}\}/', function ($m) use ($vars) {
            return array_key_exists($m[1], $vars) ? (string) $vars[$m[1]] : $m[0];
        }, $value);
    }

    /**
     * Placeholders still present after substitution.
     */
    public function unresolved(string $text): array
    {
        preg_match_all('/\{\{\s*([A-Za-z0-9_\-]+)\s*\}\}/', $text, $m);

        return array_values(array_unique($m[1]));
    }

    /**
     * Save values found in a response according to config('hie.capture').
     *
     * @return array<string,string> the variables that were updated
     */
    public function captureFrom(mixed $json, string $endpointKey): array
    {
        if (! is_array($json)) {
            return [];
        }

        $captured = [];

        foreach (config('hie.capture', []) as $variable => $keys) {
            foreach ($keys as $key) {
                $found = $this->findKey($json, $key);
                if ($found !== null && $found !== '') {
                    $captured[$variable] = $found;
                    break;
                }
            }
        }

        // SHR consent tokens are separate from claim consent tokens.
        if (in_array($endpointKey, config('hie.shr_token_endpoints', []), true)) {
            $token = $this->findKey($json, 'consent_token') ?? $this->findKey($json, 'token');
            unset($captured['consent_token']);
            if ($token) {
                $captured['shr_consent_token'] = $token;
            }
        } elseif (str_starts_with($endpointKey, 'shr.')) {
            unset($captured['consent_token']);
        }

        $this->putMany($captured);

        return $captured;
    }

    private function findKey(array $data, string $key): ?string
    {
        foreach ($data as $k => $v) {
            if ($k === $key && is_scalar($v)) {
                return (string) $v;
            }
        }
        foreach ($data as $v) {
            if (is_array($v) && ($found = $this->findKey($v, $key)) !== null) {
                return $found;
            }
        }

        return null;
    }
}
