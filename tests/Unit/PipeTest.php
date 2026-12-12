<?php

declare(strict_types=1);

namespace AlexeyTsarkov\Overpipe\Unit;

use AlexeyTsarkov\Overpipe\Pipe;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

use function AlexeyTsarkov\Overpipe\pipe;

#[Test]
#[Covers(Pipe::class)]
final class PipeTest
{
    #[DataSet([null], 'null')]
    #[DataSet([false], 'false')]
    #[DataSet([0], 'zero')]
    #[DataSet([''], 'empty string')]
    #[DataSet([[1, 2, 3]], 'array')]
    public function idReturnsInputUnchanged(mixed $input): void
    {
        Assert::same(Pipe::id()($input), $input);
    }

    /**
     * @return iterable<string, array{0: mixed, 1: callable, 2: mixed}>
     */
    public static function singleSteps(): iterable
    {
        $doubler = new class {
            public function double(int $x): int
            {
                return $x * 2;
            }
        };

        yield 'trim' => ['  hi  ', \trim(...), 'hi'];
        yield 'strlen' => ['hello', \strlen(...), 5];
        yield 'closure double' => [21, static fn(int $x): int => $x * 2, 42];
        yield 'array callable' => [21, [$doubler, 'double'], 42];
        yield 'is null' => [null, \is_null(...), true];
    }

    #[DataProvider('singleSteps')]
    public function fromAppliesCallable(mixed $input, callable $fn, mixed $expected): void
    {
        $pipe = Pipe::from($fn);

        Assert::same($pipe($input), $expected);
        Assert::same($pipe($input), $expected, 'A pipe is reusable.');
    }

    public function composeAppliesCallablesInOrder(): void
    {
        $format = Pipe::compose(
            static fn(int $n): int => $n * 2,
            static fn(int $n): string => \sprintf('Result: %d', $n),
        );

        Assert::same($format(21), 'Result: 42');
    }

    public function pipeAppendsCallableAndKeepsOriginal(): void
    {
        $base = Pipe::from(\strlen(...));
        $extended = $base->pipe(static fn(int $n): bool => $n > 3);

        Assert::notSame($base, $extended);
        Assert::same($base('hello'), 5);
        Assert::true($extended('hello'));
        Assert::false($extended('hi'));

        $normalize = Pipe::from(\trim(...))->pipe(\strtolower(...));

        Assert::same($normalize('  A  '), 'a');
        Assert::same($normalize('  B  '), 'b');
    }

    public function constructorHandlesEmptyAndNestedPipes(): void
    {
        $empty = new Pipe();

        Assert::same($empty('value'), 'value');
        Assert::same($empty(null), null);

        $prefix = Pipe::from(\trim(...));
        $suffix = Pipe::from(\strtolower(...));
        $combined = new Pipe($prefix, $suffix);

        Assert::same($combined('  ABC  '), 'abc');
    }

    /**
     * @return iterable<string, array{0: list<callable>, 1: mixed, 2: mixed}>
     */
    public static function chains(): iterable
    {
        yield 'normalize email' => [
            [\trim(...), \strtolower(...)],
            '  ADMIN@Example.COM  ',
            'admin@example.com',
        ];
        yield 'double and format' => [
            [static fn(int $n): int => $n * 2, static fn(int $n): string => \sprintf('Result: %d', $n)],
            21,
            'Result: 42',
        ];
        yield 'length then compare' => [
            [\strlen(...), static fn(int $n): bool => $n > 3],
            'hello',
            true,
        ];
        yield 'null check' => [[\is_null(...)], null, true];
    }

    /**
     * @param list<callable> $funcs
     */
    #[DataProvider('chains')]
    public function constructorRunsCallablesInOrder(array $funcs, mixed $input, mixed $expected): void
    {
        Assert::same((new Pipe(...$funcs))($input), $expected);
    }

    public function pipePropagatesCallableException(): void
    {
        Expect::exception(\LogicException::class)->withMessage('boom');

        $throw = static function (mixed $_x): never {
            throw new \LogicException('boom');
        };

        Pipe::from($throw)(1);
    }

    #[Covers('AlexeyTsarkov\Overpipe\pipe')]
    public function pipeHelperCreatesPipelineAndIdentity(): void
    {
        $normalize = pipe(\trim(...), \strtolower(...));

        Assert::same($normalize('  ABC  '), 'abc');
        Assert::same(pipe()(42), 42);
    }
}
