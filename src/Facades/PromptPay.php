<?php

namespace Mortogo321\LaravelThaiPromptPay\Facades;

use Illuminate\Support\Facades\Facade;
use Mortogo321\LaravelThaiPromptPay\PromptPayQR;

/**
 * @method static string generatePayload(?string $identifier = null, ?float $amount = null)
 * @method static string generateQRCode(?string $identifier = null, ?float $amount = null, ?int $size = null)
 * @method static string generateQRCodeBinary(?string $identifier = null, ?float $amount = null, ?int $size = null)
 * @method static array validate(string $identifier)
 * @method static array validateAmount(?float $amount)
 * @method static string|null getIdentifierType(string $identifier)
 * @method static bool isMobileNumber(string $identifier)
 * @method static bool isNationalId(string $identifier)
 * @method static bool isTaxId(string $identifier)
 * @method static bool validatePayload(string $payload)
 * @method static array getSupportedFormats()
 *
 * @see PromptPayQR
 */
class PromptPay extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'promptpay';
    }
}
