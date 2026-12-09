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
     * @param T $return
     */
    public function __construct(
        public readonly mixed $return,
    ) {}

    /**
     * @template NewT
     *
     * @param callable(T): NewT $fn
     * @param-immediately-invoked-callable $fn
     *
     * @return self<NewT>
     *
     * @pure-unless-callable-is-impure $fn
     */
    public function pipe(callable $fn): self
    {
        return new self($fn($this->return));
    }
}
