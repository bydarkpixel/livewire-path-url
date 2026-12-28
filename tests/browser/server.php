<?php

/*
 * The demo of the browser tests. To open it yourself:
 * php -S 127.0.0.1:8000 tests/browser/server.php
 */

use DarkPixel\LivewirePathUrl\LivewirePathUrlServiceProvider;
use DarkPixel\LivewirePathUrl\Tests\Fixtures\DemoServiceProvider;
use Illuminate\Http\Request;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\Foundation\Application;

require __DIR__.'/../../vendor/autoload.php';

Application::create(options: [
    'load_environment_variables' => false,
    'extra' => [
        'env' => [
            'APP_DEBUG=true',
            'APP_KEY=base64:'.base64_encode(str_repeat('a', 32)),
            'SESSION_DRIVER=cookie',
        ],
        'providers' => [
            LivewireServiceProvider::class,
            LivewirePathUrlServiceProvider::class,
            DemoServiceProvider::class,
        ],
    ],
])->handleRequest(Request::capture());
