<?php

namespace DarkPixel\LivewirePathUrl;

use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY)]
class PathUrl
{
    public function __construct(
        public ?string $as = null,
        public bool $history = false,
        public string $placeholder = 'all',
    ) {}
}
