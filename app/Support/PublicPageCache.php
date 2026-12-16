<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class PublicPageCache
{
    public const HOME_VERSION_KEY = 'portal.cache_ver.home';

    public const BUDGET_VERSION_KEY = 'portal.cache_ver.budget';

    private const HOME_REQ_ATTR = '_memo_portal_cache_home_ver';

    private const BUDGET_REQ_ATTR = '_memo_portal_cache_budget_ver';

    public static function homeVersion(): int
    {
        if (app()->bound('request') && request()->attributes->has(self::HOME_REQ_ATTR)) {
            return (int) request()->attributes->get(self::HOME_REQ_ATTR);
        }

        $version = (int) Cache::rememberForever(self::HOME_VERSION_KEY, fn (): int => 1);
        if (app()->bound('request')) {
            request()->attributes->set(self::HOME_REQ_ATTR, $version);
        }

        return $version;
    }

    public static function bumpHome(): void
    {
        $next = ((int) Cache::rememberForever(self::HOME_VERSION_KEY, fn (): int => 1)) + 1;
        Cache::put(self::HOME_VERSION_KEY, $next);

        if (app()->bound('request')) {
            request()->attributes->set(self::HOME_REQ_ATTR, $next);
        }
    }

    public static function budgetVersion(): int
    {
        if (app()->bound('request') && request()->attributes->has(self::BUDGET_REQ_ATTR)) {
            return (int) request()->attributes->get(self::BUDGET_REQ_ATTR);
        }

        $version = (int) Cache::rememberForever(self::BUDGET_VERSION_KEY, fn (): int => 1);
        if (app()->bound('request')) {
            request()->attributes->set(self::BUDGET_REQ_ATTR, $version);
        }

        return $version;
    }

    public static function bumpBudget(): void
    {
        $next = ((int) Cache::rememberForever(self::BUDGET_VERSION_KEY, fn (): int => 1)) + 1;
        Cache::put(self::BUDGET_VERSION_KEY, $next);

        if (app()->bound('request')) {
            request()->attributes->set(self::BUDGET_REQ_ATTR, $next);
        }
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
