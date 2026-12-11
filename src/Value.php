<?php

declare(strict_types=1);

namespace AlexeyTsarkov\Overpipe;

/**
 * An immutable wrapper for a single value with chained transformations.
 *
 * @template T
 *
 * @no-named-arguments
 * @readonly
 */
final class Value
{
    /**
     * Wraps the given value.
     *
     * @param T $x
     * @return self<T>
     */
    public static function from(mixed $x): self
    {
        return new Value($x);
    }

    /**
     * Stores the wrapped value.
     *
     * @param T $return
     */
    public function __construct(
        public readonly mixed $return,
    ) {}

    /**
     * Applies the callable to the wrapped value and returns a new wrapper.
     *
     * @template R
     *
     * @param callable(T): R $fn
     * @param-immediately-invoked-callable $fn
     *
     * @return self<R>
     *
     * @pure-unless-callable-is-impure $fn
     */
    public function pipe(callable $fn): self
    {
        return new self($fn($this->return));
    }
}
