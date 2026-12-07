<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class PublicPageCache
{
    public const HOME_VERSION_KEY = 'portal.cache_ver.home';

    public const BUDGET_VERSION_KEY = 'portal.cache_ver.budget';

    public static function homeVersion(): int
    {
        return (int) Cache::rememberForever(self::HOME_VERSION_KEY, fn (): int => 1);
    }

    public static function bumpHome(): void
    {
        Cache::put(self::HOME_VERSION_KEY, self::homeVersion() + 1);
    }

    public static function budgetVersion(): int
    {
        return (int) Cache::rememberForever(self::BUDGET_VERSION_KEY, fn (): int => 1);
    }

    public static function bumpBudget(): void
    {
        Cache::put(self::BUDGET_VERSION_KEY, self::budgetVersion() + 1);
    }

    /**
     * Reconstruct an Eloquent model from cached raw attributes without storing PHP objects in cache.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $modelClass
     * @param  array<string, mixed>|null  $attributes
     * @return TModel|null
     */
    public static function hydrateModel(string $modelClass, ?array $attributes): ?Model
    {
        if (! is_array($attributes) || $attributes === []) {
            return null;
        }

        /** @var TModel $model */
        $model = new $modelClass;
        $model->setRawAttributes($attributes, true);
        $model->exists = true;

        return $model;
    }

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $modelClass
     * @param  array<int, array<string, mixed>>  $rows
     * @return Collection<int, TModel>
     */
    public static function hydrateCollection(string $modelClass, array $rows, ?callable $afterHydrate = null): Collection
    {
        return collect($rows)->map(function (array $row) use ($modelClass, $afterHydrate) {
            $attrs = $row['attributes'] ?? $row;
            $model = self::hydrateModel($modelClass, $attrs);

            if ($model && $afterHydrate) {
                $afterHydrate($model, $row);
            }

            return $model;
        })->filter()->values();
    }
}
