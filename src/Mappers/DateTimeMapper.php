<?php

namespace Rakoitde\FromArray\Mappers;

use DateTimeImmutable;
use InvalidArgumentException;

final class DateTimeMapper implements MapperInterface
{
    public function map(mixed $value, string $key): mixed
    {
        try {
            return new DateTimeImmutable($value);
        } catch (\Throwable) {
            throw new InvalidArgumentException(
                "Invalid datetime value for '$key'",
            );
        }
    }
}
