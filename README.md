Simple Repository
==============================================================================================
![GitHub Release](https://img.shields.io/github/v/release/web-fu/simple-repository?label=stable&style=for-the-badge)
[![PHP 7.4 -- 8.5](https://img.shields.io/badge/PHP-7.4.0%20--%208.5-777BB4?style=for-the-badge)](https://packagist.org/packages/web-fu/simple-repository)
![GitHub Actions Workflow Status](https://img.shields.io/github/actions/workflow/status/web-fu/simple-repository/tests.yaml?style=for-the-badge&label=Tests)
[![License](https://img.shields.io/packagist/l/web-fu/simple-repository?style=for-the-badge)](LICENSE)

## A simple repository pattern implementation for PHP

This library provide a simple repository pattern implementation for PHP. It allows to easily create repositories for your models and provides a simple way to interact with the database.

This library is designed to be legacy-friendly and to work with existing codebases.

## Requirements

PHP 7.4 to 8.5, with the `pdo` and `json` extensions.

## Installation
```bash
composer require web-fu/simple-repository
```

## Usage

see `/examples` folder for usage examples.

### Models

A model maps database columns (usually the row of a `PDO` result) to its typed properties.
Columns are declared with an `@column` annotation, or with the `Column` attribute on PHP 8.0+.

```php
use WebFu\SimpleRepository\Column;
use WebFu\SimpleRepository\Model;

class User extends Model
{
    /**
     * @column(name="user_id")
     */
    protected int $id;

    #[Column(name: 'created_at', format: 'd/m/Y')]
    protected \DateTimeImmutable $createdAt;
}

$user = new User(['user_id' => '12', 'created_at' => '04/06/2026']); // unknown keys are ignored
json_encode($user); // {"user_id":12,"created_at":"04\/06\/2026"}
```

An annotation can span multiple lines. If both an annotation and an attribute are present, the annotation wins.
A malformed `@column` annotation (unbalanced parenthesis, invalid `nullable` or `length` value) throws an `\InvalidArgumentException`.

| Option     | Description |
|------------|-------------|
| `name`     | Column name. Defaults to the property name. |
| `type`     | One of the `Column` constants (`integer`, `string`, `float`, `boolean`, `json`, `enum`, `datetime`, `datetime_immutable`). When omitted, the value is cast according to the property type. |
| `default`  | Value used when the column is missing from the data, only if the property is still uninitialized (a property initializer wins). It is cast like any other value. A column present with a `null` value does not use the default. |
| `format`   | Date format, used to parse the incoming value and to serialize it (default `DATE_ATOM`). A value that does not match the format is parsed with the generic date parser. |
| `nullable` | Informational only: nullability is taken from the property type. |
| `length`   | Informational only. |

### Casting

Values are cast to the property type (or to the `type` option), so the strings returned by PDO can be used directly.
A value that cannot be cast without losing information throws a `CastingException`.

| Type | Accepted values |
|------|-----------------|
| `int` | integers, integral floats and integral numeric strings (`"5"`, `"007"`, `"5.00"`). `"1.9"` is rejected. |
| `float` | floats, integers and numeric strings |
| `bool` | booleans, integers and boolean-like strings (`"1"`, `"0"`, `"true"`, `"false"`, `"yes"`, `"no"`) |
| `string` | strings, numbers and booleans |
| `array` / `json` | arrays and JSON strings (`type="json"`) |
| `\DateTime`, `\DateTimeImmutable` | date strings, or an instance of the same class |
| enums (PHP 8.1+) | an instance, the backed value (also as a numeric string for int enums), or the case name. Backed values win over case names. Non backed enums also accept the case index. |

`null` is accepted by nullable and untyped properties, any other property throws a `CastingException`.

### Serialization

`json_encode($model)` (or `jsonSerialize()`) returns the columns by name. Dates are formatted, enums are
converted to their value (or name for non backed enums) and columns that were never initialized are left out.

### Database access

`DatabaseWrapper` is a thin, chainable wrapper around `PDO`.

```php
$db = new WebFu\SimpleRepository\DatabaseWrapper($pdo);

$row   = $db->query('SELECT * FROM user WHERE id = :id', ['id' => 1])->getRow();
$users = $db->query('SELECT * FROM user WHERE status = :status', ['status' => 'active'])->getTable();
```

Fetch helpers: `getValue()`, `getRow()`, `getColumn()`, `getTable()`, `getTableIterator()`, `getGroup()`,
`getUniqueGroup()` (the first selected column is the key, rows are associative), `getKeyPair()` and `lastId()`.
Transactions: `beginTransaction()`, `commit()`, `rollback()`.

- Only named parameters are supported. The same placeholder can be used several times in a query.
- Placeholder lookalikes inside quoted strings, comments (`--` and `/* */`) and `::` casts are left untouched.
- Backed enums are bound as their value. Convert dates and other objects yourself.
- Every failure (prepare, bind, execute, transactions, missing parameters) is reported as a `RepositoryException`.

Column names cannot be bound as parameters: never build SQL from values you did not validate (see `examples/repository.php`).

## Development

The `cmd/` scripts run the tools in the docker environment (`.dev/docker`). With a local PHP:

```bash
composer cs             # code style check (composer cs:fix to fix it)
composer phpstan        # static analysis (level 9)
composer tests          # unit tests
composer tests:coverage # unit tests, fails when the line coverage is below 90% (needs pcov or xdebug)
```

The tests use an in-memory SQLite database. `DatabaseWrapperMysqlTest` also runs against MySQL/MariaDB
(`tests/data/test.sql`, host from `DB_HOST`, default `127.0.0.1`) and is skipped when the server is not reachable.
