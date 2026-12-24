<?php

declare(strict_types=1);

namespace DPay\Connect;

use Generator;

/**
 * One page of a cursor list (onboardings, merchants, transactions, settlements), newest first.
 *
 * @template T
 */
final class CursorPage
{
    /** @var array<mixed> */
    private array $raw;

    /** @var array<int, T> */
    private array $items;

    private ?string $nextCursor;

    /**
     * @param array<mixed> $raw
     * @param array<int, T> $items
     */
    private function __construct(array $raw, array $items)
    {
        $this->raw = $raw;
        $this->items = $items;
        $next = $raw['next_cursor'] ?? null;
        $this->nextCursor = is_string($next) && $next !== '' ? $next : null;
    }

    /**
     * @template I
     * @param array<mixed> $response
     * @param callable(array<mixed>): I $model
     * @return self<I>
     */
    public static function fromArray(array $response, callable $model): self
    {
        $items = [];
        foreach (is_array($response['data'] ?? null) ? $response['data'] : [] as $row) {
            if (is_array($row)) {
                $items[] = $model($row);
            }
        }

        return new self($response, $items);
    }

    /**
     * @internal
     *
     * @template I
     * @param callable(?string): self<I> $fetch returns the page at a cursor
     * @return Generator<int, I>
     */
    public static function iterate(callable $fetch, ?string $cursor): Generator
    {
        do {
            $page = $fetch($cursor);
            foreach ($page->getItems() as $item) {
                yield $item;
            }
            $cursor = $page->getNextCursor();
        } while ($cursor !== null);
    }

    /**
     * @return array<int, T>
     */
    public function getItems(): array
    {
        return $this->items;
    }

    /** Pass it to the next list() call; null on the last page. */
    public function getNextCursor(): ?string
    {
        return $this->nextCursor;
    }

    public function hasMore(): bool
    {
        return $this->nextCursor !== null;
    }

    /**
     * @return array<mixed>
     */
    public function getRaw(): array
    {
        return $this->raw;
    }
}
