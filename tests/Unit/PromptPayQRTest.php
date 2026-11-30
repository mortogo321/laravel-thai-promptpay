<?php

namespace Mortogo321\LaravelThaiPromptPay\Tests\Unit;

use InvalidArgumentException;
use Mortogo321\LaravelThaiPromptPay\PromptPayQR;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PromptPayQRTest extends TestCase
{
    private PromptPayQR $promptPay;

    protected function setUp(): void
    {
        parent::setUp();
        $this->promptPay = new PromptPayQR;
    }

    // ===========================================
    // Mobile Number Validation Tests
    // ===========================================

    public function test_validates_thai_mobile_06_prefix(): void
    {
        $result = $this->promptPay->validate('0612345678');
        $this->assertTrue($result['valid']);
        $this->assertEquals('mobile', $result['type']);
        $this->assertEquals('0066612345678', $result['formatted']);
    }

    public function test_validates_thai_mobile_08_prefix(): void
    {
        $result = $this->promptPay->validate('0812345678');
        $this->assertTrue($result['valid']);
        $this->assertEquals('mobile', $result['type']);
        $this->assertEquals('0066812345678', $result['formatted']);
    }

    public function test_validates_thai_mobile_09_prefix(): void
    {
        $result = $this->promptPay->validate('0912345678');
        $this->assertTrue($result['valid']);
        $this->assertEquals('mobile', $result['type']);
        $this->assertEquals('0066912345678', $result['formatted']);
    }

    public function test_validates_mobile_without_leading_zero(): void
    {
        $result = $this->promptPay->validate('812345678');
        $this->assertTrue($result['valid']);
        $this->assertEquals('mobile', $result['type']);
        $this->assertEquals('0066812345678', $result['formatted']);
    }

    public function test_validates_mobile_international_format(): void
    {
        $result = $this->promptPay->validate('66812345678');
        $this->assertTrue($result['valid']);
        $this->assertEquals('mobile', $result['type']);
        $this->assertEquals('0066812345678', $result['formatted']);
    }

    public function test_validates_mobile_promptpay_format(): void
    {
        $result = $this->promptPay->validate('0066812345678');
        $this->assertTrue($result['valid']);
        $this->assertEquals('mobile', $result['type']);
        $this->assertEquals('0066812345678', $result['formatted']);
    }

    public function test_validates_mobile_with_dashes(): void
    {
        $result = $this->promptPay->validate('081-234-5678');
        $this->assertTrue($result['valid']);
        $this->assertEquals('mobile', $result['type']);
    }

    public function test_validates_mobile_with_spaces(): void
    {
        $result = $this->promptPay->validate('081 234 5678');
        $this->assertTrue($result['valid']);
        $this->assertEquals('mobile', $result['type']);
    }

    public function test_is_mobile_number_returns_true_for_valid(): void
    {
        $this->assertTrue($this->promptPay->isMobileNumber('0812345678'));
        $this->assertTrue($this->promptPay->isMobileNumber('66812345678'));
        $this->assertTrue($this->promptPay->isMobileNumber('0066812345678'));
    }

    public function test_is_mobile_number_returns_false_for_invalid(): void
    {
        $this->assertFalse($this->promptPay->isMobileNumber('0112345678')); // 01 prefix
        $this->assertFalse($this->promptPay->isMobileNumber('0212345678')); // 02 prefix (landline)
        $this->assertFalse($this->promptPay->isMobileNumber('12345'));      // too short
    }

    // ===========================================
    // National ID / Tax ID Validation Tests
    // ===========================================

    public function test_validates_13_digit_identifier_as_tax_id(): void
    {
        $result = $this->promptPay->validate('1234567890123');
        $this->assertTrue($result['valid']);
        $this->assertEquals('tax_id', $result['type']);
        $this->assertEquals('1234567890123', $result['formatted']);
    }

    public function test_is_tax_id_returns_true_for_valid(): void
    {
        $this->assertTrue($this->promptPay->isTaxId('1234567890123'));
    }

    public function test_is_tax_id_returns_false_for_phone_format(): void
    {
        $this->assertFalse($this->promptPay->isTaxId('0066812345678'));
    }

    // ===========================================
    // E-Wallet Validation Tests
    // ===========================================

    public function test_validates_15_digit_identifier_as_ewallet(): void
    {
        $result = $this->promptPay->validate('123456789012345');
        $this->assertTrue($result['valid']);
        $this->assertEquals('ewallet', $result['type']);
        $this->assertEquals('123456789012345', $result['formatted']);
    }

    // ===========================================
    // Invalid Identifier Tests
    // ===========================================

    public function test_rejects_empty_identifier(): void
    {
        $result = $this->promptPay->validate('');
        $this->assertFalse($result['valid']);
        $this->assertNotNull($result['error']);
    }

    public function test_rejects_non_numeric_identifier(): void
    {
        $result = $this->promptPay->validate('abc---xyz');
        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('numeric', $result['error']);
    }

    public function test_rejects_invalid_length(): void
    {
        $result = $this->promptPay->validate('12345'); // 5 digits - invalid
        $this->assertFalse($result['valid']);
    }

    public function test_rejects_ten_digits_without_leading_zero(): void
    {
        foreach (['1234567890', '9999999999'] as $input) {
            $result = $this->promptPay->validate($input);
            $this->assertFalse($result['valid']);
            $this->assertNull($result['type']);
            $this->assertNull($result['formatted']);
            $this->assertStringContainsString('Invalid PromptPay ID format', $result['error']);
        }
    }

    public function test_generate_payload_throws_for_ten_digits_without_leading_zero(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->promptPay->generatePayload('1234567890');
    }

    public function test_rejects_invalid_mobile_prefix(): void
    {
        // 01 prefix is not a valid mobile prefix
        $result = $this->promptPay->validate('0112345678');
        $this->assertFalse($result['valid']);
        $this->assertNull($result['type']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function acceptedMobileProvider(): array
    {
        return [
            '0812345678' => ['0812345678', '0066812345678'],
            '812345678' => ['812345678', '0066812345678'],
            '66812345678' => ['66812345678', '0066812345678'],
            '0066812345678' => ['0066812345678', '0066812345678'],
            'plus format' => ['+66 81 234 5678', '0066812345678'],
            'dashes' => ['081-234-5678', '0066812345678'],
            '06 prefix' => ['0612345678', '0066612345678'],
            '09 prefix' => ['0912345678', '0066912345678'],
            '6 prefix without zero' => ['668123456', '0066668123456'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedMobileProvider(): array
    {
        return [
            'landline 02' => ['0212345678'],
            '01 prefix' => ['0112345678'],
            'all zeros' => ['0000000000'],
            '9 digits starting 1' => ['123456789'],
            '66 then 0' => ['66012345678'],
            '0066 then 0' => ['0066012345678'],
            '10 digits starting 66' => ['6681234567'],
            '12 digits 660' => ['660812345678'],
        ];
    }

    #[DataProvider('acceptedMobileProvider')]
    public function test_accepts_mobile_formats_with_6_8_9_prefix(string $input, string $expected): void
    {
        $result = $this->promptPay->validate($input);
        $this->assertTrue($result['valid']);
        $this->assertEquals('mobile', $result['type']);
        $this->assertEquals($expected, $result['formatted']);
        $this->assertTrue($this->promptPay->isMobileNumber($input));
        $this->assertStringContainsString($expected, $this->promptPay->generatePayload($input));
    }

    #[DataProvider('rejectedMobileProvider')]
    public function test_rejects_numbers_without_6_8_9_mobile_prefix(string $input): void
    {
        $result = $this->promptPay->validate($input);
        $this->assertFalse($result['valid']);
        $this->assertFalse($this->promptPay->isMobileNumber($input));
        $this->assertSame($result['type'] === 'mobile', $this->promptPay->isMobileNumber($input));

        $this->expectException(InvalidArgumentException::class);
        $this->promptPay->generatePayload($input);
    }

    // ===========================================
    // Amount Validation Tests
    // ===========================================

    public function test_validates_null_amount(): void
    {
        $result = $this->promptPay->validateAmount(null);
        $this->assertTrue($result['valid']);
        $this->assertNull($result['error']);
    }

    public function test_rejects_zero_amount(): void
    {
        foreach ([0, 0.0, -0.0] as $amount) {
            $result = $this->promptPay->validateAmount($amount);
            $this->assertFalse($result['valid']);
            $this->assertSame('Amount must be greater than zero; omit it for an open-amount QR', $result['error']);
        }
    }

    public function test_throws_exception_for_zero_amount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->promptPay->generatePayload('0812345678', 0);
    }

    public function test_null_amount_still_generates_open_amount_payload(): void
    {
        $payload = $this->promptPay->generatePayload('0812345678');
        $this->assertStringContainsString('010211', $payload);
        $this->assertStringContainsString('53037645802TH', $payload); // no tag 54 between currency and country
    }

    public function test_validates_positive_amount(): void
    {
        $result = $this->promptPay->validateAmount(100.50);
        $this->assertTrue($result['valid']);
    }

    public function test_validates_amount_with_two_decimals(): void
    {
        $result = $this->promptPay->validateAmount(99.99);
        $this->assertTrue($result['valid']);
    }

    public function test_rejects_negative_amount(): void
    {
        $result = $this->promptPay->validateAmount(-50);
        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('negative', $result['error']);
    }

    public function test_rejects_amount_exceeding_maximum(): void
    {
        $result = $this->promptPay->validateAmount(9999999999.99);
        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('maximum', $result['error']);
    }

    public function test_rejects_amount_with_more_than_two_decimals(): void
    {
        $result = $this->promptPay->validateAmount(100.123);
        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('decimal', $result['error']);
    }

    public function test_validates_maximum_allowed_amount(): void
    {
        $result = $this->promptPay->validateAmount(999999999.99);
        $this->assertTrue($result['valid']);
    }

    public function test_validates_two_decimal_amounts_that_are_inexact_in_binary(): void
    {
        // Each of these times 100 is not a whole number in floating point,
        // e.g. 19.99 * 100 === 1998.9999999999998
        foreach ([0.07, 0.29, 0.57, 1.10, 1.15, 2.30, 4.35, 19.99] as $amount) {
            $result = $this->promptPay->validateAmount($amount);
            $this->assertTrue($result['valid'], "Amount {$amount} should be valid");
            $this->assertNull($result['error']);
        }
    }

    public function test_validates_every_two_decimal_amount_up_to_one_hundred(): void
    {
        $rejected = [];

        for ($satang = 1; $satang <= 10000; $satang++) {
            $amount = $satang / 100;

            if (! $this->promptPay->validateAmount($amount)['valid']) {
                $rejected[] = $amount;
            }
        }

        $this->assertSame([], $rejected);
    }

    public function test_validates_amounts_computed_in_floating_point(): void
    {
        // 0.1 + 0.2 === 0.30000000000000004, 1.1 * 3 === 3.3000000000000003
        foreach ([0.1 + 0.2, 1.1 * 3, 0.7 * 3] as $amount) {
            $this->assertTrue($this->promptPay->validateAmount($amount)['valid'], "Amount {$amount} should be valid");
        }
    }

    public function test_rejects_amounts_with_a_fraction_of_a_satang(): void
    {
        foreach ([0.001, 0.005, 0.015, 19.999, 123456789.123, 0.000001] as $amount) {
            $result = $this->promptPay->validateAmount($amount);
            $this->assertFalse($result['valid'], "Amount {$amount} should be invalid");
            $this->assertStringContainsString('decimal', $result['error']);
        }
    }

    public function test_rejects_nan_amount(): void
    {
        $result = $this->promptPay->validateAmount(NAN);
        $this->assertFalse($result['valid']);
    }

    // ===========================================
    // Payload Generation Tests
    // ===========================================

    public function test_generates_payload_for_mobile(): void
    {
        $payload = $this->promptPay->generatePayload('0812345678');

        $this->assertIsString($payload);
        $this->assertNotEmpty($payload);
        $this->assertStringStartsWith('00', $payload); // Payload format indicator
    }

    public function test_generates_payload_with_amount(): void
    {
        $payload = $this->promptPay->generatePayload('0812345678', 100.50);

        $this->assertIsString($payload);
        $this->assertStringContainsString('54', $payload); // Amount tag
        $this->assertStringContainsString('100.50', $payload);
    }

    public function test_generates_payload_without_amount(): void
    {
        $payloadWithoutAmount = $this->promptPay->generatePayload('0812345678');
        $payloadWithAmount = $this->promptPay->generatePayload('0812345678', 100);

        // Payload with amount should be longer
        $this->assertGreaterThan(strlen($payloadWithoutAmount), strlen($payloadWithAmount));
    }

    public function test_payload_contains_correct_currency(): void
    {
        $payload = $this->promptPay->generatePayload('0812345678');

        // Currency tag 53 with THB code 764
        $this->assertStringContainsString('5303764', $payload);
    }

    public function test_payload_contains_correct_country(): void
    {
        $payload = $this->promptPay->generatePayload('0812345678');

        // Country tag 58 with TH
        $this->assertStringContainsString('5802TH', $payload);
    }

    public function test_payload_ends_with_crc(): void
    {
        $payload = $this->promptPay->generatePayload('0812345678');

        // CRC tag 63 with 04 length
        $this->assertMatchesRegularExpression('/6304[A-F0-9]{4}$/', $payload);
    }

    public function test_throws_exception_for_invalid_identifier(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->promptPay->generatePayload('invalid');
    }

    public function test_throws_exception_for_negative_amount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->promptPay->generatePayload('0812345678', -100);
    }

    public function test_throws_exception_for_excessive_decimals(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->promptPay->generatePayload('0812345678', 100.123);
    }

    public function test_generates_known_payload_vectors(): void
    {
        // Expected strings are assembled by hand from the EMVCo tag layout and their
        // CRCs come from an independent CRC-16/CCITT-FALSE implementation, so they pin
        // the POI method (11 static / 12 with amount), the sub-tag per identifier type
        // (01 mobile, 02 tax ID, 03 e-wallet), the amount format and the checksum.
        $vectors = [
            ['0812345678', null, '00020101021129370016A0000006770101110113006681234567853037645802TH6304823E'],
            ['0812345678', 19.99, '00020101021229370016A000000677010111011300668123456785303764540519.995802TH63043835'],
            ['1234567890123', null, '00020101021129370016A0000006770101110213123456789012353037645802TH630433FC'],
            ['123456789012345', 100.50, '00020101021229390016A000000677010111031512345678901234553037645406100.505802TH63042E89'],
        ];

        foreach ($vectors as [$identifier, $amount, $expected]) {
            $this->assertSame($expected, $this->promptPay->generatePayload($identifier, $amount));
        }
    }

    // ===========================================
    // CRC Validation Tests
    // ===========================================

    public function test_validates_correct_payload_crc(): void
    {
        $payload = $this->promptPay->generatePayload('0812345678');

        $this->assertTrue($this->promptPay->validatePayload($payload));
    }

    public function test_validates_correct_payload_with_amount_crc(): void
    {
        $payload = $this->promptPay->generatePayload('0812345678', 100.50);

        $this->assertTrue($this->promptPay->validatePayload($payload));
    }

    public function test_rejects_corrupted_payload(): void
    {
        $payload = $this->promptPay->generatePayload('0812345678');
        // Corrupt the payload by changing a character
        $corrupted = substr($payload, 0, 10) . 'X' . substr($payload, 11);

        $this->assertFalse($this->promptPay->validatePayload($corrupted));
    }

    public function test_rejects_payload_with_wrong_crc(): void
    {
        $payload = $this->promptPay->generatePayload('0812345678');
        // Replace last 4 characters (CRC) with wrong value
        $wrongCrc = substr($payload, 0, -4) . '0000';

        $this->assertFalse($this->promptPay->validatePayload($wrongCrc));
    }

    public function test_rejects_too_short_payload(): void
    {
        $this->assertFalse($this->promptPay->validatePayload('1234'));
    }

    // ===========================================
    // QR Code Generation Tests
    // ===========================================

    public function test_generates_qr_code_data_uri(): void
    {
        $qrCode = $this->promptPay->generateQRCode('0812345678');

        $this->assertStringStartsWith('data:image/png;base64,', $qrCode);
    }

    public function test_generates_qr_code_with_custom_size(): void
    {
        $smallQr = $this->promptPay->generateQRCode('0812345678', null, 100);
        $largeQr = $this->promptPay->generateQRCode('0812345678', null, 500);

        // Larger QR should have more data
        $this->assertGreaterThan(strlen($smallQr), strlen($largeQr));
    }

    public function test_generates_qr_code_binary(): void
    {
        $binary = $this->promptPay->generateQRCodeBinary('0812345678');

        $this->assertIsString($binary);
        // PNG signature
        $this->assertStringStartsWith("\x89PNG", $binary);
    }

    // ===========================================
    // Helper Method Tests
    // ===========================================

    public function test_get_identifier_type_returns_mobile(): void
    {
        $this->assertEquals('mobile', $this->promptPay->getIdentifierType('0812345678'));
    }

    public function test_get_identifier_type_returns_tax_id(): void
    {
        $this->assertEquals('tax_id', $this->promptPay->getIdentifierType('1234567890123'));
    }

    public function test_get_identifier_type_returns_ewallet(): void
    {
        $this->assertEquals('ewallet', $this->promptPay->getIdentifierType('123456789012345'));
    }

    public function test_get_identifier_type_returns_null_for_invalid(): void
    {
        $this->assertNull($this->promptPay->getIdentifierType('invalid'));
    }

    public function test_get_supported_formats_returns_array(): void
    {
        $formats = PromptPayQR::getSupportedFormats();

        $this->assertIsArray($formats);
        $this->assertArrayHasKey('mobile', $formats);
        $this->assertArrayHasKey('national_id', $formats);
        $this->assertArrayHasKey('tax_id', $formats);
        $this->assertArrayHasKey('ewallet', $formats);
        $this->assertArrayHasKey('bank_account', $formats);
    }

    public function test_mobile_format_is_supported(): void
    {
        $formats = PromptPayQR::getSupportedFormats();

        $this->assertTrue($formats['mobile']['supported']);
        $this->assertEquals('01', $formats['mobile']['sub_tag']);
    }

    public function test_bank_account_is_not_supported(): void
    {
        $formats = PromptPayQR::getSupportedFormats();

        $this->assertFalse($formats['bank_account']['supported']);
        $this->assertNull($formats['bank_account']['sub_tag']);
    }

    // ===========================================
    // Constructor Defaults
    // ===========================================

    public function test_generate_payload_requires_identifier_without_default(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A PromptPay identifier is required.');

        (new PromptPayQR)->generatePayload();
    }

    public function test_default_identifier_is_used_when_none_given(): void
    {
        $promptPay = new PromptPayQR(defaultIdentifier: '0812345678');

        $this->assertSame($promptPay->generatePayload('0812345678'), $promptPay->generatePayload());
        $this->assertSame(
            $promptPay->generatePayload('0812345678', 50.0),
            $promptPay->generatePayload(null, 50.0)
        );
    }

    public function test_explicit_identifier_wins_over_default(): void
    {
        $promptPay = new PromptPayQR(defaultIdentifier: '0812345678');

        $this->assertSame(
            (new PromptPayQR)->generatePayload('0912345678'),
            $promptPay->generatePayload('0912345678')
        );
    }

    public function test_default_size_is_used_when_none_given(): void
    {
        $promptPay = new PromptPayQR(defaultSize: 200);

        $binary = $promptPay->generateQRCodeBinary('0812345678');

        $this->assertSame((new PromptPayQR)->generateQRCodeBinary('0812345678', null, 200), $binary);
        $this->assertNotSame((new PromptPayQR)->generateQRCodeBinary('0812345678'), $binary);
    }

    public function test_explicit_size_wins_over_default(): void
    {
        $promptPay = new PromptPayQR(defaultSize: 200);

        $this->assertSame(
            (new PromptPayQR)->generateQRCodeBinary('0812345678'),
            $promptPay->generateQRCodeBinary('0812345678', null, 300)
        );
    }
}
