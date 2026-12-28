<div>
    <p id="state">category={{ $category }} color={{ $color?->value }} page={{ $products->currentPage() }} search={{ $search }}</p>

    @foreach (['shoes', 'hats'] as $option)
        <a id="{{ $option }}" href="{{ $this->pathUrl(['category' => $option]) }}" wire:click.prevent="$set('category', '{{ $option }}')">{{ $option }}</a>
        <a id="navigate-{{ $option }}" href="{{ $this->pathUrl(['category' => $option]) }}" wire:navigate>{{ $option }}</a>
    @endforeach

    <button id="red" wire:click="$set('color', 'red')">red</button>
    <button id="blue" wire:click="$set('color', 'blue')">blue</button>
    <button id="reset" wire:click="choose('')">reset</button>
    <button id="slow" wire:click="choose('slow', null, 700)">slow</button>
    <button id="unicode" wire:click="choose('Černé boty & 50% #1?')">unicode</button>
    <button id="slash" wire:click="choose('a/b')">slash</button>
    <button id="hats-3" wire:click="choosePage('hats', 3)">hats, page 3</button>
    <button id="page-2" wire:click="setPage(2)">page 2</button>
    <input id="search" wire:model.live.debounce.10ms="search">

    <a id="home" href="/" wire:navigate>home</a>
    <a id="plain" href="/plain">plain page</a>
</div>
