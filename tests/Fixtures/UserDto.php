<?php

namespace Tests\Fixtures;

use DateTimeImmutable;
use Rakoitde\FromArray\FromArrayTrait;
use Rakoitde\FromArray\MapFrom;
use Rakoitde\FromArray\Mappers\DateTimeMapper;

class UserDto
{
    use FromArrayTrait;

    public string $firstName;

    protected int $age;

    public int|string $union;

    public ?string $nullable;

    #[MapFrom('created_at', mapper: DateTimeMapper::class)]
    protected DateTimeImmutable $createdAt;

    #[MapFrom('nickname', mapper: 'upper')]
    public string $nickname;

    protected static function customMappers(): array
    {
        return [
            'upper' => fn(string $v) => strtoupper($v),
        ];
    }

    public function setAge(int $age): void
    {
        $this->age = $age;
    }

    public function getAge(): int
    {
        return $this->age;
    }

    public function setCreatedAt(DateTimeImmutable $dt): void
    {
        $this->createdAt = $dt;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
