<?php

declare(strict_types=1);

namespace SkyNet\DataStructures;

use RuntimeException;

final class ArrayStack
{
    private array $items = [];

    public function push(mixed $item): void
    {
        $this->items[] = $item;
    }

    public function pop(): mixed
    {
        if ($this->isEmpty()) {
            throw new RuntimeException('Stack underflow: cargo hold is empty.');
        }
        return array_pop($this->items);
    }

    public function peek(): mixed
    {
        if ($this->isEmpty()) {
            throw new RuntimeException('Stack is empty: nothing on top.');
        }
        return $this->items[count($this->items) - 1];
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function size(): int
    {
        return count($this->items);
    }

    public function toArray(): array
    {
        return array_reverse($this->items);
    }
}
