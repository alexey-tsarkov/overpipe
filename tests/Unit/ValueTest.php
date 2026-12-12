<?php

declare(strict_types=1);

namespace AlexeyTsarkov\Overpipe\Unit;

use AlexeyTsarkov\Overpipe\Value;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Data\DataSet;
use Testo\Expect;
use Testo\Test;

use function AlexeyTsarkov\Overpipe\value;

#[Test]
#[Covers(Value::class)]
final class ValueTest
{
    #[DataSet([42], 'int')]
    #[DataSet([0], 'zero')]
    #[DataSet([false], 'false')]
    #[DataSet([''], 'empty string')]
    #[DataSet([null], 'null')]
    #[DataSet([[]], 'empty array')]
    #[DataSet([3.14], 'float')]
    #[DataSet([\PHP_INT_MAX], 'max int')]
    public function fromWrapsValue(mixed $input): void
    {
        $value = Value::from($input);

        Assert::instanceOf($value, Value::class);
        Assert::same($value->return, $input);
    }

    public function fromReturnsNewInstance(): void
    {
        $first = Value::from(1);
        $second = Value::from(1);

        Assert::notSame($first, $second);
    }

    public function pipeReturnsNewInstanceAndKeepsOriginal(): void
    {
        $original = Value::from('hello');
        $result = $original->pipe(\strtoupper(...));

        Assert::notSame($result, $original);
        Assert::same($original->return, 'hello');
        Assert::same($result->return, 'HELLO');
    }

    /**
     * @return iterable<string, array{0: mixed, 1: callable, 2: mixed}>
     */
    public static function transformations(): iterable
    {
        yield 'int to int' => [21, static fn(int $x): int => $x * 2, 42];
        yield 'string to int' => ['hello', \strlen(...), 5];
        yield 'string to upper' => ['admin', \strtoupper(...), 'ADMIN'];
        yield 'int to bool' => [1, static fn(int $x): bool => $x > 0, true];
        yield 'array to count' => [[1, 2, 3], \count(...), 3];
        yield 'null stays null' => [null, static fn(mixed $x): mixed => $x, null];
    }

    #[DataProvider('transformations')]
    public function pipeAppliesTransformation(mixed $input, callable $fn, mixed $expected): void
    {
        Assert::same(Value::from($input)->pipe($fn)->return, $expected);
    }

    public function pipeChainsInOrder(): void
    {
        $result = Value::from('  ADMIN@Example.COM  ')
            ->pipe(\trim(...))
            ->pipe(\strtolower(...))
            ->pipe(\ucfirst(...))
            ->return;

        Assert::same($result, 'Admin@example.com');
    }

    public function pipeSupportsInvokableObject(): void
    {
        $exclaim = new class {
            public function __invoke(string $x): string
            {
                return $x . '!';
            }
        };

        Assert::same(Value::from('hello')->pipe($exclaim)->return, 'hello!');
    }

    public function pipePropagatesCallableException(): void
    {
        Expect::exception(\LogicException::class)->withMessage('boom');

        $throw = static function (mixed $_x): never {
            throw new \LogicException('boom');
        };

        Value::from(1)->pipe($throw);
    }

    #[Covers('AlexeyTsarkov\Overpipe\value')]
    public function valueHelperWrapsAndTransforms(): void
    {
        $result = value('hello')->pipe(\strtoupper(...))->return;

        Assert::same($result, 'HELLO');
    }
}
