<?php

namespace DarkPixel\LivewirePathUrl\Tests\Fixtures;

use DarkPixel\LivewirePathUrl\PathUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('demo::layout')]
class Catalog extends Component
{
    use WithPagination;

    #[PathUrl(history: true)]
    public string $category = '';

    #[PathUrl(history: true)]
    public ?Color $color = null;

    #[Url(history: true)]
    public string $search = '';

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function choose(string $category, ?string $color = null, int $milliseconds = 0): void
    {
        usleep($milliseconds * 1000);

        $this->category = $category;
        $this->color = Color::tryFrom((string) $color);
    }

    public function choosePage(string $category, int $page): void
    {
        $this->category = $category;
        $this->setPage($page);
    }

    public function render(): View
    {
        $page = $this->getPage();

        return view()->file(__DIR__.'/views/catalog.blade.php', [
            'products' => new LengthAwarePaginator(["Product {$page}"], 5, 1, $page),
        ]);
    }
}
