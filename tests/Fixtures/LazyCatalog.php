<?php

namespace DarkPixel\LivewirePathUrl\Tests\Fixtures;

use Livewire\Attributes\Lazy;

#[Lazy]
class LazyCatalog extends Catalog
{
    public function placeholder(): string
    {
        return '<div><p id="state">loading</p></div>';
    }
}
