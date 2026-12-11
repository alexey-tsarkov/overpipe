<?php

declare(strict_types=1);

namespace AlexeyTsarkov\Overpipe;

/**
 * A null-safe wrapper that short-circuits on null.
 *
 * @template T
 *
 * @no-named-arguments
 * @readonly
 */
final class Option
{
    /**
     * Wraps a non-null value; returns null when the value is absent.
     *
     * @param ?T $x
     * @return ($x is null ? null : self<T>)
     */
    public static function fromNullable(mixed $x): ?self
    {
        if ($x === null) {
            return null;
        }

        return new self($x);
    }

    /**
     * Stores a non-null value.
     *
     * @param T $return
     */
    public function __construct(
        public readonly mixed $return,
    ) {
        \assert($return !== null, 'Option cannot wrap null');
    }

    /**
     * Applies the callable to the wrapped value; returns null when the result is null.
     *
     * @template R
     *
     * @param callable(T): ?R $fn
     * @param-immediately-invoked-callable $fn
     *
     * @return ?self<R>
     *
     * @pure-unless-callable-is-impure $fn
     */
    public function pipe(callable $fn): ?self
    {
        return self::fromNullable($fn($this->return));
    }
}
