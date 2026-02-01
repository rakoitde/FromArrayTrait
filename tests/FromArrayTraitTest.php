<?php

namespace Tests;

use DateTimeImmutable;
use ErrorException;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\UserDto;

class FromArrayTraitTest extends TestCase
{
    public function testBasicSnakeCaseMapping(): void
    {
        $dto = UserDto::fromArray([
            'first_name' => 'Max',
        ]);

        $this->assertSame('Max', $dto->firstName);
    }

    public function testNullableProperty(): void
    {
        $dto = UserDto::fromArray([
            'nullable' => null,
        ]);

        $this->assertSame(null, $dto->nullable);
    }

    public function testSetterIsUsedForProtectedProperty(): void
    {
        $dto = UserDto::fromArray([
            'age' => '42',
        ]);

        $this->assertSame(42, $dto->getAge());
    }

    public function testUnionTypeCasting(): void
    {
        $dto = UserDto::fromArray([
            'union' => 21,
        ]);

        $this->assertIsInt($dto->union);
        $this->assertSame(21, $dto->union);

        $dto = UserDto::fromArray([
            'union' => '21',
        ]);

        $this->assertIsString($dto->union);
        $this->assertSame('21', $dto->union);
    }

    public function testAttributeBasedDateTimeMapper(): void
    {
        $dto = UserDto::fromArray([
            'created_at' => '2025-01-30 12:00:00',
        ]);

        $this->assertInstanceOf(DateTimeImmutable::class, $dto->getCreatedAt());
        $this->assertSame(
            '2025-01-30 12:00:00',
            $dto->getCreatedAt()->format('Y-m-d H:i:s'),
        );
    }

    public function testRegistryMapper(): void
    {
        $dto = UserDto::fromArray([
            'nickname' => 'max',
        ]);

        $this->assertSame('MAX', $dto->nickname);
    }

    public function testUnknownFieldsAreIgnored(): void
    {
        $dto = UserDto::fromArray([
            'does_not_exist' => 'foo',
            'first_name' => 'Anna',
        ]);

        $this->assertSame('Anna', $dto->firstName);
    }

    public function testNotNullableProperty(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $dto = UserDto::fromArray([
            'firstName' => null,
        ]);
    }

    public function testInvalidTypeThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        UserDto::fromArray([
            'age' => new \stdClass(),
        ]);
    }

    public function testInvalidDateTimeThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        UserDto::fromArray([
            'created_at' => 'not-a-date',
        ]);
    }
}
