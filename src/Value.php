<?php

declare(strict_types=1);

namespace AlexeyTsarkov\Overpipe;

/**
 * @template T
 *
 * @no-named-arguments
 * @readonly
 */
final class Value
{
    /**
     * @param T $x
     * @return self<T>
     */
    public static function from(mixed $x): self
    {
        return new Value($x);
    }

    /**
     * @param T $return
     */
    public function __construct(
        public readonly mixed $return,
    ) {}

    /**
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
