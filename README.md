# rakoitde/fromarray

A lightweight PHP trait to create DTOs from arrays with **type safety**, **attribute-based mapping**, and **custom mappers**.

Designed for modern PHP (8.0+) projects that need clean, reusable, and explicit array-to-object hydration.

---

## Features

- Create objects from arrays using `fromArray()`
- Attribute-based mapping with `#[MapFrom]`
- Automatic `snake_case → camelCase` mapping
- Strict type validation (including union types)
- Support for public properties and setters
- Custom mappers via attributes or registry
- Built-in `DateTimeImmutable` mapper

---

## Installation

Install via Composer:

```bash
composer require rakoitde/fromarray
```

## Usage

### Basic DTO

```php
use Rakoitde\FromArray\FromArrayTrait;

class UserDto
{
    use FromArrayTrait;

    public string $firstName;
    public int $age;
}
```

```php
$user = UserDto::fromArray([
    'first_name' => 'Max',
    'age' => 42,
]);
```

## Attribute-Based Mapping

Use `#[MapFrom]` to explicitly map array keys to properties or setters.

```php
use Rakoitde\FromArray\FromArrayTrait;
use Rakoitde\FromArray\MapFrom;

class UserDto
{
    use FromArrayTrait;

    #[MapFrom('first_name')]
    public string $firstName;
}
```

### Custom Mapper (Attribute-Based)

You can attach mapper classes directly via attributes.

```php
use Rakoitde\FromArray\FromArrayTrait;
use Rakoitde\FromArray\MapFrom;
use Rakoitde\FromArray\Mappers\DateTimeMapper;

class UserDto
{
    use FromArrayTrait;

    #[MapFrom('created_at', mapper: DateTimeMapper::class)]
    protected \DateTimeImmutable $createdAt;

    public function setCreatedAt(\DateTimeImmutable $date): void
    {
        $this->createdAt = $date;
    }
}
```

```php
$user = UserDto::fromArray([
    'created_at' => '2025-01-30 12:00:00',
]);
```

## Registry-Based Custom Mappers (Optional)

DTOs may define reusable mappers by overriding `customMappers()`:

```php
use Rakoitde\FromArray\Mappers\DateTimeMapper;

protected static function customMappers(): array
{
    return [
        'datetime' => new DateTimeMapper(),
        'upper' => fn(string $v) => strtoupper($v),
    ];
}
```

```php
#[MapFrom('username', mapper: 'upper')]
public string $username;
```

## Creating a Custom Mapper

```php
namespace App\Mappers;

use Rakoitde\FromArray\Mappers\MapperInterface;

final class UuidMapper implements MapperInterface
{
    public function map(mixed $value, string $key): mixed
    {
        return Uuid::fromString($value);
    }
}
```

```php
#[MapFrom('user_id', mapper: UuidMapper::class)]
protected Uuid $userId;
```

## Error Handling

- Unknown fields are ignored by default
- Invalid types or mapper failures throw `InvalidArgumentException`
- Union types are fully supported

## Requirements

- PHP 8.0+
- Composer

## License

MIT License
