<?php

namespace Mortogo321\LaravelThaiPromptPay\Tests\Feature;

use Mortogo321\LaravelThaiPromptPay\Facades\PromptPay;
use Mortogo321\LaravelThaiPromptPay\PromptPayQR;
use Mortogo321\LaravelThaiPromptPay\Tests\TestCase;

class ConfigDefaultsTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('promptpay.qr_size', 200);
        $app['config']->set('promptpay.default_identifier', '0812345678');
    }

    public function test_class_and_alias_resolve_to_the_same_instance(): void
    {
        $this->assertSame(app(PromptPayQR::class), app('promptpay'));
    }

    public function test_facade_uses_default_identifier(): void
    {
        $this->assertSame(
            (new PromptPayQR)->generatePayload('0812345678'),
            PromptPay::generatePayload()
        );
    }

    public function test_payload_endpoint_uses_default_identifier(): void
    {
        $this->postJson('/promptpay/payload', [])
            ->assertStatus(200)
            ->assertJson([
                'identifier' => '0812345678',
                'payload' => (new PromptPayQR)->generatePayload('0812345678'),
            ]);
    }

    public function test_generate_endpoint_uses_default_identifier_and_size(): void
    {
        $this->postJson('/promptpay/generate', [])
            ->assertStatus(200)
            ->assertJson([
                'type' => 'mobile',
                'qr_code' => (new PromptPayQR)->generateQRCode('0812345678', null, 200),
            ]);
    }

    public function test_generate_endpoint_explicit_values_win(): void
    {
        $this->postJson('/promptpay/generate', ['identifier' => '0912345678', 'size' => 300])
            ->assertStatus(200)
            ->assertJson([
                'identifier' => '0912345678',
                'qr_code' => (new PromptPayQR)->generateQRCode('0912345678', null, 300),
            ]);
    }

    public function test_download_endpoint_uses_defaults(): void
    {
        $response = $this->postJson('/promptpay/download', []);

        $response->assertStatus(200)->assertHeader('Content-Type', 'image/png');
        $this->assertSame(
            (new PromptPayQR)->generateQRCodeBinary('0812345678', null, 200),
            $response->getContent()
        );
    }
}
