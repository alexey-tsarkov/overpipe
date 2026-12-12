<?php

declare(strict_types=1);

namespace AlexeyTsarkov\Overpipe\Unit;

use AlexeyTsarkov\Overpipe\Option;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

use function AlexeyTsarkov\Overpipe\option;

#[Test]
#[Covers(Option::class)]
final class OptionTest
{
    public function fromNullableReturnsNullForNull(): void
    {
        Assert::null(Option::fromNullable(null));
    }

    #[DataSet([0], 'zero')]
    #[DataSet([false], 'false')]
    #[DataSet([''], 'empty string')]
    #[DataSet(['0'], 'zero string')]
    #[DataSet([[]], 'empty array')]
    #[DataSet([3.14], 'float')]
    #[DataSet(['value'], 'string')]
    public function fromNullableWrapsEveryNonNullValue(mixed $input): void
    {
        $option = Option::fromNullable($input);

        Assert::instanceOf($option, Option::class);
        Assert::same($option->return, $input);
    }

    public function pipeTransformsValue(): void
    {
        $result = Option::fromNullable('hello')->pipe(\strtoupper(...));

        Assert::instanceOf($result, Option::class);
        Assert::same($result->return, 'HELLO');
    }

    /**
     * @return iterable<string, array{0: mixed, 1: callable, 2: mixed}>
     */
    public static function transformations(): iterable
    {
        yield 'string to int' => ['hello', \strlen(...), 5];
        yield 'int to string' => [42, static fn(int $x): string => (string) $x, '42'];
        yield 'zero is kept' => ['', \strlen(...), 0];
        yield 'false is kept' => [1, static fn(int $_x): bool => false, false];
        yield 'null terminates' => ['hello', static fn(string $_x): ?string => null, null];
        yield 'null input short-circuits' => [
            null,
            static fn(mixed $_x): mixed => throw new \LogicException('must not run'),
            null,
        ];
    }

    #[DataProvider('transformations')]
    public function pipeReturnsCallableResult(mixed $input, callable $fn, mixed $expected): void
    {
        $result = Option::fromNullable($input)?->pipe($fn);

        Assert::same($result?->return, $expected);
    }

    public function pipeChainsAndStopsAtFirstNull(): void
    {
        $finalCalled = false;

        $result = Option::fromNullable('  ADMIN  ')
            ->pipe(\trim(...))
            ?->pipe(\strtolower(...))
            ?->pipe(static fn(string $_x): ?string => null)
            ?->pipe(static function (string $x) use (&$finalCalled): string {
                $finalCalled = true;

                return $x . '!';
            });

        Assert::null($result);
        Assert::false($finalCalled);
    }

    public function nullShortCircuitsWithoutCallingCallable(): void
    {
        $called = false;

        $result = Option::fromNullable(null)?->pipe(static function (mixed $x) use (&$called): mixed {
            $called = true;

            return $x;
        });

        Assert::null($result);
        Assert::false($called);
    }

    public function pipePropagatesCallableException(): void
    {
        Expect::exception(\LogicException::class)->withMessage('boom');

        $throw = static function (mixed $_x): never {
            throw new \LogicException('boom');
        };

        Option::fromNullable(1)->pipe($throw);
    }

    #[Covers('AlexeyTsarkov\Overpipe\option')]
    public function optionHelperHandlesNullAndValues(): void
    {
        $option = option('hello');

        Assert::instanceOf($option, Option::class);
        Assert::same($option->return, 'hello');
        Assert::null(option(null));
    }
}
