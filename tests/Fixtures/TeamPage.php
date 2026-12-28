<?php

namespace DarkPixel\LivewirePathUrl\Tests\Fixtures;

use DarkPixel\LivewirePathUrl\PathUrl;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Only the server may choose the team, and it checks the visitor when the page loads. */
#[Layout('demo::layout')]
class TeamPage extends Component
{
    #[Locked]
    #[PathUrl(history: true)]
    public string $team = '';

    #[PathUrl(history: true)]
    public string $tab = '';

    public function mount(): void
    {
        abort_if($this->team === 'secret', 403);
    }

    public function open(string $team): void
    {
        $this->team = $team;
    }

    public function render(): string
    {
        return <<<'HTML'
            <div>
                <p id="state">team={{ $team }} tab={{ $tab }}</p>
                <button id="blue" wire:click="open('blue')">blue</button>
                <button id="photos" wire:click="$set('tab', 'photos')">photos</button>
            </div>
            HTML;
    }
}
