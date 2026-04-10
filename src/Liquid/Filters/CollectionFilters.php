<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Filters;

use Bnussbau\TrmnlLiquid\Liquid\Support\GroupedCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Keepsuit\Liquid\Filters\FiltersProvider;

class CollectionFilters extends FiltersProvider
{
    public function map_to_i(mixed $collection): mixed
    {
        if (! is_iterable($collection)) {
            return $collection;
        }

        return collect($collection)
            ->map(fn (mixed $item): int => (int) $item)
            ->values()
            ->all();
    }

    public function group_by(mixed $collection, string $key): mixed
    {
        if (! is_iterable($collection)) {
            return $collection;
        }

        return new GroupedCollection(collect($collection)
            ->groupBy(fn (mixed $item): mixed => $this->getValue($item, $key))
            ->map(fn (Collection $group, mixed $groupKey): array => [$groupKey, $group->values()->all()])
            ->values()
            ->all());
    }

    public function sample(mixed $array): mixed
    {
        if (! is_array($array)) {
            return $array;
        }

        if ($array === []) {
            return null;
        }

        return Arr::random($array);
    }

    public function find_by(mixed $collection, string $key, mixed $value, mixed $fallback = null): mixed
    {
        if (! is_iterable($collection)) {
            return $fallback;
        }

        foreach ($collection as $item) {
            if ($this->getValue($item, $key) == $value) {
                return $item;
            }
        }

        return $fallback;
    }

    protected function getValue(mixed $item, string $key): mixed
    {
        if (is_array($item)) {
            return $item[$key] ?? null;
        }

        if (is_object($item)) {
            return $item->{$key} ?? null;
        }

        return null;
    }
}
