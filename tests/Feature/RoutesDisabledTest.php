<?php

namespace Mortogo321\LaravelThaiPromptPay\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Mortogo321\LaravelThaiPromptPay\Tests\TestCase;

class RoutesDisabledTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('promptpay.routes_enabled', false);
    }

    public function test_package_routes_are_not_registered(): void
    {
        $this->assertFalse(Route::has('promptpay.generate'));
        $this->assertFalse(Route::has('promptpay.payload'));
        $this->assertFalse(Route::has('promptpay.download'));
    }

    public function test_generate_endpoint_returns_404(): void
    {
        $this->postJson('/promptpay/generate', ['identifier' => '0812345678'])
            ->assertStatus(404);
    }
}
