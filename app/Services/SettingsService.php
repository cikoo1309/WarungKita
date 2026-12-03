<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class SettingsService
{
    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $settings = Setting::query()
            ->whereIn('key', array_keys($this->definitions()))
            ->get()
            ->mapWithKeys(fn (Setting $setting): array => [
                $setting->key => $this->castValue($setting),
            ])
            ->all();

        $defaults = collect($this->definitions())
            ->map(fn (array $definition): mixed => $definition['default'])
            ->all();

        return array_replace($defaults, $settings);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function putMany(array $values): void
    {
        DB::transaction(function () use ($values): void {
            foreach ($this->definitions() as $key => $definition) {
                if (! array_key_exists($key, $values)) {
                    continue;
                }

                [$value, $type] = $this->storeValue($values[$key]);

                Setting::query()->updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => $value,
                        'type' => $type,
                        'group' => $definition['group'],
                    ],
                );
            }
        });
    }

    /**
     * @return array<string, array{default: mixed, group: string}>
     */
    private function definitions(): array
    {
        return [
            'business_name' => [
                'default' => config('dapurkita.business_name'),
                'group' => 'business',
            ],
            'business_phone' => [
                'default' => '',
                'group' => 'business',
            ],
            'business_address' => [
                'default' => '',
                'group' => 'business',
            ],
            'business_timezone' => [
                'default' => config('dapurkita.business_timezone'),
                'group' => 'business',
            ],
            'currency' => [
                'default' => config('dapurkita.currency'),
                'group' => 'business',
            ],
        ];
    }

    private function castValue(Setting $setting): mixed
    {
        return match ($setting->type) {
            'integer' => (int) $setting->value,
            'boolean' => filter_var($setting->value, FILTER_VALIDATE_BOOL),
            'json' => json_decode((string) $setting->value, true) ?? [],
            default => (string) ($setting->value ?? ''),
        };
    }

    /**
     * @return array{0: string|null, 1: string}
     */
    private function storeValue(mixed $value): array
    {
        return match (true) {
            is_bool($value) => [$value ? '1' : '0', 'boolean'],
            is_int($value) => [(string) $value, 'integer'],
            is_array($value) => [json_encode($value), 'json'],
            default => [$value === null ? null : (string) $value, 'string'],
        };
    }
}
