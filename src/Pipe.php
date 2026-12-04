<?php

declare(strict_types=1);

namespace AlexeyTsarkov\Overpipe;

/**
 * @template In
 * @template Out
 */
final class Pipe
{
    /** @var list<callable(mixed): mixed> */
    private array $funcs = [];

    /**
     * @param callable(mixed): mixed ...$funcs
     */
    public function __construct(callable ...$funcs)
    {
        foreach ($funcs as $fn) {
            if ($fn instanceof self) {
                \array_push($this->funcs, ...$fn->funcs);
            } else {
                $this->funcs[] = $fn;
            }
        }
    }

    /**
     * @param In $x
     * @return Out
     */
    public function __invoke(mixed ...$args): mixed
    {
        foreach ($this->funcs as $fn) {
            $args = [$fn(...$args)];
        }

        return \array_shift($array);
    }

    /**
     * @template NewOut
     *
     * @param callable(Out): NewOut $fn
     * @return self<In, NewOut>
     */
    public function pipe(callable $fn): self
    {
        return new self($this, $fn);
    }
}
