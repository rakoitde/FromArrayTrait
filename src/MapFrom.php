<?php

namespace Rakoitde\FromArray;

use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
class MapFrom
{
    public function __construct(
        public string $key,
        public ?string $mapper = null,
    ) {}
}
