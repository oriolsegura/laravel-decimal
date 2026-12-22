# Laravel Decimal

[![Latest Version on Packagist](https://img.shields.io/packagist/v/oriolsegura/laravel-decimal.svg?style=flat-square&color=blue)](https://packagist.org/packages/oriolsegura/laravel-decimal)
![PHP Version](https://img.shields.io/badge/PHP-%E2%89%A58.2-777BB4?style=flat-square&logo=php&logoColor=white)
![Laravel Version](https://img.shields.io/badge/Laravel-11%20%7C%2012%20%7C%2013-FF2D20?style=flat-square&logo=laravel)
![License](https://img.shields.io/packagist/l/oriolsegura/laravel-decimal.svg?style=flat-square)
[![Tests](https://img.shields.io/github/actions/workflow/status/oriolsegura/laravel-decimal/tests.yml?style=flat-square&branch=master&label=tests)](https://github.com/oriolsegura/laravel-decimal/actions)
[![Code Coverage](https://img.shields.io/codecov/c/github/oriolsegura/laravel-decimal?style=flat-square&logo=codecov)](https://codecov.io/gh/oriolsegura/laravel-decimal)
[![Mutation testing badge](https://img.shields.io/endpoint?style=flat-square&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Foriolsegura%2Flaravel-decimal%2Fmaster)](https://dashboard.stryker-mutator.io/reports/github.com/oriolsegura/laravel-decimal/master)
[![Total Downloads](https://img.shields.io/packagist/dt/oriolsegura/laravel-decimal.svg?style=flat-square)](https://packagist.org/packages/oriolsegura/laravel-decimal)

**Immutable, arbitrary-precision decimal arithmetic for Laravel.** Laravel Decimal uses BCMath for exact decimal calculations and integrates with Eloquent attribute casting.

## Features

- Exact arithmetic and comparisons with integer, fixed-point, and scientific notation inputs.
- Exact terminating division, configurable automatic precision, and Half-Up Rounding.
- Mathematical expression evaluation and collection summation.
- Canonical decimal strings for Eloquent casting and JSON serialization.

## Requirements

- PHP 8.2 or later in the PHP 8.x series and `ext-bcmath`.
- Laravel 11, 12, or 13 with a compatible PHP version.

## Installation

```bash
composer require oriolsegura/laravel-decimal
```

## Arithmetic

```php
use OriolSegura\Decimal\Decimal;

echo Decimal::from('0.1')->plus('0.2')->toString(); // '0.3'
```

## Eloquent integration

```php
use Illuminate\Database\Eloquent\Model;
use OriolSegura\Decimal\Decimal;

class Product extends Model
{
    protected $casts = [
        'price' => Decimal::class,
    ];
}

$product = new Product;
$product->price = '19.99';
$product->price = $product->price->plus('5.50');

echo $product->price->toString(); // '25.49'
```

## Documentation

See the [official GitHub Wiki](https://github.com/oriolsegura/laravel-decimal/wiki) for usage, the API reference, mathematical guarantees and limitations, database storage, migration, and development.

## License

Laravel Decimal is open-source software licensed under the [MIT license](LICENSE).
