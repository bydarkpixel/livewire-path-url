<?php

namespace DarkPixel\LivewirePathUrl\Tests\Fixtures;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('demo::layout')]
class Home extends Component
{
    public function render(): View
    {
        return view()->file(__DIR__.'/views/home.blade.php');
    }
}
