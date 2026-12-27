<?php

declare(strict_types=1);

class Container implements \ArrayAccess
{
    private array $values = [];

    private array $resolved = [];

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->values[$offset] = $value;
    }

    #[\ReturnTypeWillChange]
    public function offsetGet(mixed $offset): mixed
    {
        if (! isset($this->values[$offset])) {
            throw new \Exception(sprintf('Unknown container key: "%s"', $offset));
        }
        $this->resolved[$offset] ??= $this->values[$offset]($this);
        return $this->resolved[$offset];
    }

    #[\ReturnTypeWillChange]
    public function offsetExists(mixed $offset): bool
    {
        return isset($this->values[$offset]);
    }

    public function offsetUnset(mixed $offset): void
    {
    }
}
