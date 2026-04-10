<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Support;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use JsonSerializable;
use Traversable;

/**
 * Result of the group_by filter, behaving like a Ruby Hash.
 *
 * Iterates as [key, items] pairs (like Hash#each in a Liquid for loop) and
 * encodes to a JSON object keyed by group (like JSON.generate on a Hash).
 *
 * @implements IteratorAggregate<int, array{0: mixed, 1: array<int, mixed>}>
 */
final readonly class GroupedCollection implements Countable, IteratorAggregate, JsonSerializable
{
    /**
     * @param  list<array{0: mixed, 1: array<int, mixed>}>  $pairs
     */
    public function __construct(private array $pairs) {}

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->pairs);
    }

    public function count(): int
    {
        return count($this->pairs);
    }

    /**
     * Index access in Liquid ({{ grouped[0] }}) resolves through property lookup.
     */
    public function __isset(string $name): bool
    {
        return is_numeric($name) && isset($this->pairs[(int) $name]);
    }

    /**
     * @return array{0: mixed, 1: array<int, mixed>}|null
     */
    public function __get(string $name): ?array
    {
        return is_numeric($name) ? ($this->pairs[(int) $name] ?? null) : null;
    }

    public function jsonSerialize(): \stdClass
    {
        $groups = [];

        foreach ($this->pairs as [$key, $items]) {
            $groups[is_scalar($key) ? (string) $key : json_encode($key)] = $items;
        }

        return (object) $groups;
    }
}
