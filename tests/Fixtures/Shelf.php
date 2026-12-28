<?php

namespace DarkPixel\LivewirePathUrl\Tests\Fixtures;

use DarkPixel\LivewirePathUrl\PathUrl;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Other types, other names and no history, inside of a localized page. */
#[Layout('demo::layout')]
class Shelf extends Component
{
    #[PathUrl(as: 'groesse', placeholder: 'any')]
    public ?Size $size = null;

    #[PathUrl]
    public int $row = 1;

    public function render(): string
    {
        return <<<'HTML'
            <div>
                <p id="state">size={{ $size?->value }} row={{ $row }}</p>
                <button id="large" wire:click="$set('size', 2)">large</button>
                <button id="row-5" wire:click="$set('row', 5)">row 5</button>
            </div>
            HTML;
    }
}
