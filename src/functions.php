<?php

declare(strict_types=1);

namespace AlexeyTsarkov\Overpipe;

/**
 * Creates a reusable pipeline from the given callables.
 *
 * @param callable(mixed): mixed ...$funcs
 * @param-later-invoked-callable $funcs
 *
 * @return Pipe<mixed, mixed>
 *
 * @no-named-arguments
 */
function pipe(callable ...$funcs): Pipe
{
    return new Pipe(...$funcs);
}

/**
 * Wraps a value for chained transformations.
 *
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
 * Wraps a nullable value, returning null for null input.
 *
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
