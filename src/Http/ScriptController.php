<?php

namespace DarkPixel\LivewirePathUrl\Http;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ScriptController
{
    public const PATH = __DIR__.'/../../resources/js/path-url.js';

    public function __invoke(): BinaryFileResponse
    {
        return response()->file(self::PATH, [
            'Content-Type' => 'text/javascript; charset=utf-8',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
