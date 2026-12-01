<?php

declare(strict_types=1);

namespace AlexeyTsarkov\Overpipe;

/**
 * @template T
 */
final class Option
{
    /**
     * @param ?T $x
     *
     * @return ($x is null ? null : self<T>)
     */
    public static function wrap(mixed $x): ?self
    {
        if ($x === null) {
            return null;
        }

        return new self($x);
    }

    /**
     * @param T $return
     */
    public function __construct(
        private(set) mixed $return,
    ) {
        \assert($return !== null);
    }

    /**
     * @template Return
     *
     * @param callable(T): ?Return $fn
     *
     * @return ?self<Return>
     */
    public function pipe(callable $fn): ?self
    {
        return self::wrap($fn($this->return));
    }
}
