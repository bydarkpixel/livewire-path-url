<?php

namespace DarkPixel\LivewirePathUrl\Tests\Fixtures;

use Livewire\Attributes\Layout;
use Livewire\Component;

/** A page that has the filters in a component inside of it. */
#[Layout('demo::layout')]
class Shop extends Component
{
    public function render(): string
    {
        return '<div><livewire:catalog /></div>';
    }
}
