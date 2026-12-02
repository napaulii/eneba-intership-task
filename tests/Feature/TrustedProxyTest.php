<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/_proto-test', fn () => ['secure' => request()->isSecure(), 'host' => request()->getHost()]);
});

it('ignores forwarded headers when no proxy is trusted (default)', function () {
    config(['trustedproxy.proxies' => null]);

    $this->getJson('/_proto-test', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'evil.example'])
        ->assertJson(['secure' => false])
        ->assertJsonMissing(['host' => 'evil.example']);
});

it('trusts forwarded headers from the platform proxy when configured', function () {
    config(['trustedproxy.proxies' => '*']);

    $this->getJson('/_proto-test', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'pixelkeys.example'])
        ->assertJson(['secure' => true, 'host' => 'pixelkeys.example']);
});
