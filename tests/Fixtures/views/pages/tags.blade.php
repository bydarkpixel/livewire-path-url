<?php

use DarkPixel\LivewirePathUrl\PathUrl;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('demo::layout')] class extends Component
{
    #[PathUrl(history: true)]
    public ?string $tag = null;
};
?>

<div>
    <p id="state">tag={{ $tag }}</p>
    <button id="new" wire:click="$set('tag', 'new')">new</button>
    <button id="old" wire:click="$set('tag', 'old')">old</button>
    <a id="home" href="/" wire:navigate>home</a>
</div>
