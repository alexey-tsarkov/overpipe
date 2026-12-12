# 🌊 Overpipe

> A PHP library for functional pipelining, null-safe transformations, and composable function chains.

PHP 8.1+. Zero dependencies.

---

## Table of Contents

- [What is it?](#what-is-it)
- [Installation](#installation)
- [Quick Start](#quick-start)
- [Components](#components)
  - [`Value`](#value)
  - [`Option`](#option)
  - [`Pipe`](#pipe)
- [Overpipe vs `|>`](#overpipe-vs-)
- [License](#license)

---

## What is it?

**Overpipe** is a lightweight, zero-dependency PHP library that brings functional pipelining to PHP 8.1+.

It provides three primitives that map directly to what `|>` does — but as first-class, composable objects:

| Primitive | Maps to | Purpose |
|-----------|---------|---------|
| [`Value`](#value) | OOP-style `\|>` | Chain transformations on a single value |
| [`Option`](#option) | Null-safe `\|>` | Short-circuit on `null` |
| [`Pipe`](#pipe) | Composed / lazy `\|>` | Reusable, composable function chains |

---

## Installation

Requires **PHP 8.1+**.

```bash
composer require alexey-tsarkov/overpipe
```

---

## Quick Start

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use AlexeyTsarkov\Overpipe\Pipe;

use function AlexeyTsarkov\Overpipe\{value, option, pipe};

// Value — OOP-style |>
$result = value(42)
    ->pipe(fn($x) => $x * 2)
    ->pipe(fn($x) => $x + 10)
    ->return;
// 94

// Option — null-safe |>
$user = getUser();
$name = option($user)
    ?->pipe(fn($u) => $u->name)
    ?->pipe(strtoupper(...))
    ?->return;

// Pipe — composed, lazy |>
$normalize = pipe(trim(...), strtolower(...));
$email = $normalize('  ADMIN@Example.COM  '); // "admin@example.com"

// Typed factories — precise generic inference
$length = Pipe::from(strlen(...)); // Pipe<string, int>
$length('hello'); // 5
```

---

## Components

### `Value`

OOP-style `|>` — chain transformations on a single value.

```php
value('hello')
    ->pipe(strlen(...))
    ->pipe(fn($n) => $n > 0)
    ->return;
// true
```

Each `pipe()` produces a new `Value` with the transformed type. The `$return` property is `public readonly`.

- **Immutable** — each `pipe()` returns a new instance
- **Type-safe** — `@template` annotations for IDE/PHPStan support
- **Read-only** — `public readonly` property

### `Option`

Null-safe `|>` — short-circuits on `null`.

```php
option(getUser())
    ?->pipe(fn($u) => $u->name)
    ?->pipe(strtoupper(...))
    ?->return;
// If getUser() returns null → result is null. No crashes.
```

`Option::fromNullable($x)` returns `null` when `$x === null`. `pipe()` calls `fromNullable()` on the result, so any callable returning `null` terminates the chain.

- **Null-aware** — `Option::fromNullable()` and `pipe()` both return `?self`
- **Non-null value** — an `Option` instance always wraps a non-null value; `null` is the absence of a value
- **Type-safe** — `@template` annotations for IDE/PHPStan support

### `Pipe`

Composed, lazy `|>` — reusable function chains.

```php
$format = pipe(
    fn($n) => $n * 2,
    fn($n) => sprintf("Result: %d", $n),
    strtoupper(...)
);

$format(21); // "RESULT: 42"
```

`Pipe` is a first-class value: define once, call many times. It can be composed with other `Pipe` objects and extended with `pipe()`.

- **Reusable** — define once, call many times with different arguments
- **Composable** — nest `Pipe` objects inside other `Pipe` constructors
- **First-class** — pass `Pipe` as an argument, store it, return it
- **Typed** — use `Pipe::id()`, `Pipe::from()`, and `Pipe::compose()` for precise generic inference

| Factory | Resulting type |
|---------|----------------|
| `Pipe::id()` | `Pipe<T, T>` |
| `Pipe::from($fn)` | `Pipe<A, B>` |
| `Pipe::compose($f, $g)` | `Pipe<A, C>` |
| `pipe(...$fns)` | `Pipe<mixed, mixed>` |

`pipe()` accepts zero or more callables, so `pipe()` creates an identity pipeline. Because heterogeneous variadic chains cannot be expressed in PHPDoc, `pipe()` is intentionally typed as `Pipe<mixed, mixed>`; the factories above preserve types instead. `->pipe()` keeps the input type and updates only the output type:

```php
$isLong = Pipe::from(strlen(...))
    ->pipe(fn($n) => $n > 3); // Pipe<string, bool>

$isLong('hello'); // true
```

---

## Overpipe vs `|>`

PHP 8.5+ shipped with the `|>` operator. It's excellent for inline chains:

```php
$result = $input
    |> trim(...)
    |> strtolower(...)
    |> strlen(...);
```

But `|>` is an **expression** — it can't be stored, composed, or made null-safe. Overpipe fills those gaps.

### 1. Null-safe chaining with `Option`

`|>` has no null awareness. A `null` in the chain propagates and likely causes a fatal error.

```php
// With |> — crashes if getUser() returns null
$result = getUser()?->name |> strtoupper(...);

// With Overpipe — graceful short-circuit
$result = option(getUser())
    ?->pipe(fn($u) => $u->name)
    ?->pipe(strtoupper(...))
    ?->return;
```

### 2. Reusable, first-class pipelines

`|>` is an expression — you can't assign it to a variable.

```php
// With |> — not possible
$cleanInput = fn($x) => strtolower(trim($x)); // not a pipeline, just a closure

// With Overpipe — first-class value
$cleanInput = pipe(trim(...), strtolower(...));
$length1 = $cleanInput("  Hello  ");
$length2 = $cleanInput("  World  ");
```

### 3. Generic type inference

`|>` has no type system awareness. Overpipe uses `@template` annotations for generic type inference.

```php
/**
 * @template T
 * @param T $x
 * @return Value<T>
 */
function value(mixed $x): Value;

/**
 * @template R
 * @param callable(T): R $fn
 * @return self<R>
 */
public function pipe(callable $fn): self;

/**
 * @template A
 * @template B
 * @param callable(A): B $fn
 * @return self<A, B>
 */
public static function from(callable $fn): self;

/**
 * @template A
 * @template B
 * @template C
 * @param callable(A): B $first
 * @param callable(B): C $second
 * @return self<A, C>
 */
public static function compose(callable $first, callable $second): self;
// PHPStan/Psalm understands the type flow through the entire chain
```

Typed factories preserve the flow: `Pipe::from(strlen(...))` is `Pipe<string, int>`, and `->pipe()` changes only the output type. Dynamic chains built with `pipe()` stay `Pipe<mixed, mixed>` by design.

### 4. Composable pipeline fragments

`Pipe` objects are first-class values. Build small, testable fragments and compose them.

```php
$authPipeline = pipe(
    validateToken(...),
    decodePayload(...),
    checkPermissions(...)
);

$apiPipeline = pipe(
    parseRequest(...),
    $authPipeline,      // ✅ reuse a named pipeline
    executeQuery(...),
    formatResponse(...)
);
```

---

## License

MIT
