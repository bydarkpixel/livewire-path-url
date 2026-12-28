<?php

namespace DarkPixel\LivewirePathUrl\Tests\Fixtures;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class AllowScriptsWithNonce
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        // Livewire needs eval for the expressions in wire:click, as long as its CSP mode is off.
        $response->headers->set('Content-Security-Policy', "script-src 'nonce-{$nonce}' 'unsafe-eval'");

        return $response;
    }
}
