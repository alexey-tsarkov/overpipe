<?php

declare(strict_types=1);

namespace AlexeyTsarkov\Overpipe;

/**
 * @template T
 */
final class Value
{
    /**
     * @param T $return
     */
    public function __construct(
        public readonly mixed $return,
    ) {}

    /**
     * @template Return
     *
     * @param callable(T): Return $fn
     *
     * @return self<Return>
     */
    public function pipe(callable $fn): self
    {
        return new self($fn($this->return));
    }
}
