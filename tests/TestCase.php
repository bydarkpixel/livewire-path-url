<?php

namespace DarkPixel\LivewirePathUrl\Tests;

use DarkPixel\LivewirePathUrl\LivewirePathUrlServiceProvider;
use DarkPixel\LivewirePathUrl\Tests\Fixtures\DemoServiceProvider;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as TestbenchTestCase;

abstract class TestCase extends TestbenchTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Livewire keeps the scripts of a page that ended with an error for the next one.
        Livewire::flushState();
    }

    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            LivewirePathUrlServiceProvider::class,
            DemoServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
    }

    /** The snapshot of the component with the filters, as the browser gets it. */
    protected function snapshot(TestResponse $page): string
    {
        preg_match_all('/wire:snapshot="([^"]+)"/', $page->assertOk()->getContent(), $matches);

        return collect($matches[1])
            ->map(fn (string $snapshot) => html_entity_decode($snapshot, ENT_QUOTES))
            ->first(fn (string $snapshot) => isset(json_decode($snapshot, true)['memo']['pathUrl']));
    }

    /** @return array<string, mixed> */
    protected function pathUrl(string $snapshot): array
    {
        return json_decode($snapshot, true)['memo']['pathUrl'];
    }

    /** Sends what Livewire sends from the browser. */
    protected function sendUpdate(string $snapshot, array $updates = [], array $calls = []): TestResponse
    {
        return $this->withHeaders(['X-Livewire' => '1'])->postJson(Livewire::getUpdateUri(), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => $updates,
                'calls' => array_map(fn (array $call) => ['method' => $call[0], 'params' => $call[1], 'metadata' => []], $calls),
            ]],
        ]);
    }

    protected function snapshotOf(TestResponse $update): string
    {
        return $update->assertOk()->json('components.0.snapshot');
    }
}
