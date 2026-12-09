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
     * @param callable(In): mixed $first
     * @param-later-invoked-callable $first
     *
     * @param callable(mixed): mixed ...$funcs
     * @param-later-invoked-callable $funcs
     */
    public function __construct(callable $first, callable ...$funcs)
    {
        $flat = $first instanceof self ? $first->funcs : [$first];
        foreach ($funcs as $fn) {
            if ($fn instanceof self) {
                \array_push($flat, ...$fn->funcs);
            } else {
                $flat[] = $fn;
            }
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
            $x = $fn($x);
        }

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
        return new self($this, $fn);
    }
}
