<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class ProductionStage extends Model
{
    protected $guarded = [];

    protected $casts = [
        'sort_order' => 'integer',
        'is_final'   => 'boolean',
        'is_active'  => 'boolean',
    ];

    protected static ?Collection $cache = null;

    public static function flushCache(): void
    {
        static::$cache = null;
    }

    public static function ordered(bool $onlyActive = false): Collection
    {
        if (static::$cache === null) {
            static::$cache = static::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        return $onlyActive
            ? static::$cache->where('is_active', true)->values()
            : static::$cache->values();
    }

    public static function wipStages(): Collection
    {
        return static::ordered(true)->where('is_final', false)->values();
    }

    public static function codes(): array
    {
        return static::ordered()->pluck('code')->all();
    }

    public static function findCode(?string $code): ?self
    {
        if ($code === null || $code === '') {
            return null;
        }

        return static::ordered()->firstWhere('code', $code);
    }

    public static function nameOf(?string $code): string
    {
        $stage = static::findCode($code);

        return $stage ? $stage->name : ucfirst(str_replace('_', ' ', (string) $code));
    }

    public static function colourOf(?string $code, string $default = '#e2e8f0'): string
    {
        $stage = static::findCode($code);

        return $stage && $stage->colour ? $stage->colour : $default;
    }

    public static function costTypeOf(?string $code): ?string
    {
        $stage = static::findCode($code);

        return $stage ? $stage->cost_type : null;
    }

    public static function isFinalCode(?string $code): bool
    {
        $stage = static::findCode($code);

        return $stage ? (bool) $stage->is_final : false;
    }

    public static function defaultWipCode(): ?string
    {
        $stage = static::wipStages()->first();

        return $stage ? $stage->code : null;
    }

    public static function finalCode(): ?string
    {
        $stage = static::ordered(true)->firstWhere('is_final', true);

        return $stage ? $stage->code : null;
    }

    public static function nextCodeOf(?string $code): ?string
    {
        if (static::isFinalCode($code)) {
            return null;
        }

        $stages = static::ordered(true)->values();
        $index = $stages->search(fn ($stage) => $stage->code === $code);

        if ($index === false) {
            return $stages->first()->code ?? null;
        }

        return $stages->get($index + 1)->code ?? null;
    }

    public static function makeCode(string $name): string
    {
        $base = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($name)), '_');
        $base = $base !== '' ? substr($base, 0, 35) : 'stage';

        $code = $base;
        $i = 2;
        while (static::query()->where('code', $code)->exists()) {
            $code = $base . '_' . $i;
            $i++;
        }

        return $code;
    }
}
