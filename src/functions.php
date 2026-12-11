<?php

declare(strict_types=1);

namespace AlexeyTsarkov\Overpipe;

/**
 * @template In
 * @template Out
 *
 * @param callable(In): mixed $first
 * @param-later-invoked-callable $first
 *
 * @param callable(mixed): mixed ...$funcs
 * @param-later-invoked-callable $funcs
 *
 * @return Pipe<In, Out>
 *
 * @no-named-arguments
 */
function pipe(callable $first, callable ...$funcs): Pipe
{
    return new Pipe($first, ...$funcs);
}

/**
 * @template T
 *
 * @param T $x
 * @return Value<T>
 *
 * @no-named-arguments
 */
function value(mixed $x): Value
{
    return Value::from($x);
}

/**
 * @template T
 *
 * @param ?T $x
 * @return ($x is null ? null : Option<T>)
 *
 * @no-named-arguments
 */
function option(mixed $x): ?Option
{
    return Option::fromNullable($x);
}
