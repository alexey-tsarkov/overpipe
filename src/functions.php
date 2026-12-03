<?php

declare(strict_types=1);

namespace AlexeyTsarkov\Overpipe;

/**
 * @template In
 * @template Out
 * @param callable(mixed): mixed ...$funcs
 * @return Pipe<In, Out>
 * @no-named-arguments
 */
function pipe(callable ...$funcs): Pipe
{
    return new Pipe(...$funcs);
}

/**
 * @template T
 * @param T $x
 * @return Value<T>
 * @no-named-arguments
 */
function value(mixed $x): Value
{
    return new Value($x);
}

/**
 * @template T
 * @param ?T $x
 * @return ($x is null ? null : Option<T>)
 * @no-named-arguments
 */
function option(mixed $x): ?Option
{
    return Option::fromNullable($x);
}
