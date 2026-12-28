<?php

namespace DarkPixel\LivewirePathUrl\Tests\Fixtures;

use DarkPixel\LivewirePathUrl\PathUrl;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('demo::layout')]
class RequiredCatalog extends Component
{
    #[PathUrl]
    public string $category = '';

    #[PathUrl]
    public Color $color = Color::Red;

    #[PathUrl]
    public int $row = 1;

    public string $mounted = '';

    public function mount(string $category, Color $color, int $row): void
    {
        $this->mounted = "{$category}|{$color->value}|{$row}";
    }

    public function render(): string
    {
        return '<div>mounted={{ $mounted }} category={{ $category }} color={{ $color->value }} row={{ $row }}</div>';
    }
}
