<?php

namespace DarkPixel\LivewirePathUrl;

use Illuminate\Support\Arr;

final class Canonical
{
    /** @param array<int, string> $query Query parameters that belong to the canonical address. */
    public static function link(array $query = []): string
    {
        $address = request()->attributes->get(SupportPathUrl::KEY);

        $url = $address?->url() ?? url()->current();
        $query = Arr::query(Arr::only(request()->query(), $query));

        return '<link rel="canonical" href="'.e($query === '' ? $url : "{$url}?{$query}").'">';
    }
}
