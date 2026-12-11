<?php

declare(strict_types=1);

namespace AlexeyTsarkov\Overpipe;

/**
 * @template In
 * @template Out
 *
 * @no-named-arguments
 * @readonly
 */
final class Pipe
{
    /** @var list<callable(mixed): mixed> */
    private readonly array $funcs;

    /**
     * @template A
     *
     * @return self<A, A>
     */
    public static function id(): self
    {
        return new self();
    }

    /**
     * @template A
     * @template B
     *
     * @param callable(A): B $fn
     * @param-later-invoked-callable $fn
     *
     * @return self<A, B>
     */
    public static function from(callable $fn): self
    {
        return new self($fn);
    }

    /**
     * @template A
     * @template B
     * @template C
     *
     * @param callable(A): B $first
     * @param-later-invoked-callable $first
     *
     * @param callable(B): C $second
     * @param-later-invoked-callable $second
     *
     * @return self<A, C>
     */
    public static function compose(callable $first, callable $second): self
    {
        return new self($first, $second);
    }

    /**
     * @param (callable(mixed): mixed)|self<mixed, mixed> ...$funcs
     * @param-later-invoked-callable $funcs
     */
    public function __construct(callable ...$funcs)
    {
        $flat = [];
        foreach ($funcs as $fn) {
            if ($fn instanceof self) {
                \array_push($flat, ...$fn->funcs);
                continue;
            }

            $flat[] = $fn;
        }

        $this->funcs = $flat;
    }

    /**
     * @param In $x
     * @return Out
     */
    public function __invoke(mixed $x): mixed
    {
        foreach ($this->funcs as $fn) {
            // @mago-expect analysis:mixed-assignment
            $x = $fn($x);
        }

        // @mago-expect analysis:mixed-return-statement
        return $x;
    }

    /**
     * @template NewOut
     *
     * @param callable(Out): NewOut $fn
     * @param-later-invoked-callable $fn
     *
     * @return self<In, NewOut>
     */
    public function pipe(callable $fn): self
    {
        return self::compose($this, $fn);
    }
}
