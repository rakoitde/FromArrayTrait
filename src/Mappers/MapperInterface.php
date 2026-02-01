<?php

namespace Rakoitde\FromArray\Mappers;

interface MapperInterface
{
    public function map(mixed $value, string $key): mixed;
}
