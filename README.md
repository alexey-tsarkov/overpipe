# 🌊 Overpipe

> A PHP library for functional pipelining, null-safe transformations, and composable function chains.

`|>` is great for inline expressions. Overpipe solves what `|>` can't.

---

## Table of Contents

- [What is it?](#what-is-it)
- [Installation](#installation)
- [Quick Start](#quick-start)
- [Components](#components)
  - [`Value`](#value)
  - [`Pipe`](#pipe)
  - [`Option`](#option)
- [Overpipe vs `|>`](#overpipe-vs-)
- [License](#license)

---

## What is it?

**Overpipe** is a lightweight, zero-dependency PHP library that adds three things `|>` doesn't provide:

1. **Null-safe chaining** — `Option<T>` short-circuits on `null`
2. **Reusable, first-class pipelines** — `Pipe<TIn, TOut>` objects you can store, pass, and compose
3. **Generic type inference** — `@template` annotations for PHPStan/Psalm

---

## Installation

```bash
composer require alexey-tsarkov/overpipe
```

---

## Quick Start

```php
// Value — chain transformations
$result = value(42)
    ->pipe(fn($x) => $x * 2)
    ->pipe(fn($x) => $x + 10)
    ->return;
// 94

// Option — null-safe chaining
$user = getUser();
$name = option($user)
    ?->pipe(fn($u) => $u->name)
    ?->pipe(ucfisrt(...))
    ?->return;

// Pipe — compose and reuse function chains
$normalize = pipe(trim(...), strtolower(...));
$email = $normalize('  ADMIN@Example.COM  ');
```

---

## Components

### `Value`

A generic wrapper around a single value. Each `pipe()` call produces a **new** `Value<T>` with the transformed type.

```php
value('hello')               // Value<string>
    ->pipe(strlen(...))      // Value<int>
    ->pipe(fn($n) => $n > 0) // Value<bool>
    ->return;                // true
```

- **Immutable** — each `pipe()` returns a new instance
- **Type-safe** — `@template` annotations for IDE/PHPStan support
- **Read-only** — `$return` uses `private(set)`

### `Pipe`

A chain of callables that can be invoked as a single function. Supports composition via the constructor and `pipe()` method.

```php
$format = pipe(
    fn($n) => $n * 2,
    sprintf("Result: %d", ?),
    strtoupper(...),
);

$format(21); // "RESULT: 42"
```

- **Reusable** — define once, call many times
- **Composable** — nest `Pipe` objects inside other `Pipe` constructors
- **First-class** — pass `Pipe` as an argument, store it, return it

### `Option`

A `Maybe` type that gracefully handles `null` in transformation chains.

```php
option(getUser())
    ?->pipe(fn($u) => $u->name)
    ?->pipe(strtoupper(...))
    ?->return;
// If getUser() returns null → result is null. No crashes.
```

If any callable returns `null`, the chain short-circuits and returns `null`.

---

## Overpipe vs `|>`

PHP 8.4+ `|>` is excellent for inline chains:

```php
$result = $input
    |> trim(...)
    |> strtolower(...)
    |> strlen(...);
```

But `|>` has three hard limits. Here's what Overpipe adds:

### 1. Null-safe chaining with `Option`

`|>` has no null awareness. A `null` value propagates through the chain and likely causes a fatal error.

```php
// With |> — crashes if getUser() returns null
$result = getUser() |> getPosts(...);

// With Overpipe — graceful short-circuit
$result = option(getUser())
    ?->pipe(getPosts(...))
    ?->return;
```

### 2. Reusable, first-class pipelines

`|>` is an **expression** — you can't assign it to a variable.

```php
// With |> — not possible
$cleanInput = trim(...) |> strtolower(...); // ❌

// With Overpipe — first-class value
$cleanInput = pipe(trim(...), strtolower(...));
$length1 = $cleanInput("  Hello  ");
$length2 = $cleanInput("  World  ");
```

### 3. Generic type inference

`|>` has no type system awareness. Overpipe uses `@template` annotations for full generic type inference.

```php
/** @template T */
function value(mixed $x): Value;

/** @template Return */
public function pipe(callable(T): Return): Value<Return>;
// PHPStan/Psalm understands the type flow through the entire chain
```

### 4. Composable pipeline fragments

`Pipe` objects are first-class values. You can build small, testable fragments and compose them.

```php
$authPipeline = pipe(
    validateToken(...),
    decodePayload(...),
    checkPermissions(...)
);

$apiPipeline = pipe(
    parseRequest(...),
    $authPipeline,        // ✅ reuse a named pipeline
    executeQuery(...),
    formatResponse(...)
);
```

---

## License

MIT
