# Changelog

All notable changes to `laravel-thai-promptpay` will be documented in this file.

## v3.0.0 - 2026-11-30

This is a major version: input that 2.x accepted is now rejected, the `qr_size` and `default_identifier` config keys now take effect, and three method signatures changed. Projects on PHP 8.2 or Laravel 10 stay on v2.2.1.

### Fixed
- 10-digit identifiers without a leading 0 (e.g. `1234567890`) were accepted and encoded as a 12-character proxy (`001234567890`); they are now rejected.
- Mobile numbers must have a subscriber number starting with 6, 8 or 9 in every accepted format (`0812345678`, `812345678`, `66812345678`, `0066812345678`). Numbers such as `0212345678`, `0000000000`, `123456789` and `66012345678` were accepted and are now rejected. `isMobileNumber()` uses the same rule, so it now also returns `true` for the 9-digit form and `false` for `66...`/`0066...` numbers with another prefix.
- Amount `0` produced an open-amount QR. `validateAmount(0)` now fails with "Amount must be greater than zero; omit it for an open-amount QR", and `generatePayload()`, the QR methods and the API endpoints reject it. Pass `null` or omit the amount for an open-amount QR.
- The published config keys `qr_size` and `default_identifier` (`PROMPTPAY_QR_SIZE`, `PROMPTPAY_DEFAULT_IDENTIFIER`) were never read. `qr_size` is now the default size, and `default_identifier` is used when no identifier is given, in the class/facade methods and in the three API endpoints.

### Added
- `routes_enabled` config key (`PROMPTPAY_ROUTES_ENABLED`, default `true`) to turn off the package's three `/promptpay` routes.
- `PromptPayQR` is bound in the container and `promptpay` is an alias of it, so dependency injection receives the configured instance.

### Changed
- `generatePayload()`, `generateQRCode()` and `generateQRCodeBinary()` accept `null` for the identifier, and the QR methods for the size. A subclass that overrides them must widen its parameter types.
- Dropped the untested Laravel 10 and PHP 8.2 support claims: `php` is now `^8.3` and `illuminate/support` is `^11.0|^12.0|^13.0`, matching the CI matrix.

## v2.2.1 - 2026-11-30

### Fixed
- `validateAmount()` rejected valid two-decimal amounts such as `19.99`, `1.10` and `2.30` with "Amount must have at most 2 decimal places", which also broke `generatePayload()`, the QR methods and all three API endpoints for those amounts. The check tested `fmod($amount * 100, 1)` exactly, and `19.99 * 100` is `1998.9999999999998` in binary floating point. Amounts are now compared with the nearest whole satang within a tolerance; a fraction of a satang is still rejected.
- `endroid/qr-code` constraint narrowed from `^5.0|^6.0` to `^6.0`. The QR builder call has used the v6 constructor since v2.1.0 and fails on 5.x with "Unknown named parameter $writer".

### Added
- Tests: regression tests for the amount check and known-payload vectors that pin the POI method, the sub-tag per identifier type, the amount format and the CRC.

## v2.2.0 - 2026-10-29

### Changed
- Added Laravel 13 support (`illuminate/support` `^13.0`).
- Test suite now also runs against Orchestra Testbench 11 (`^10.0|^11.0`); verified on Laravel 13.39, PHPUnit 13.4, PHP 8.5 (68 tests, 151 assertions).
- Code style: Pint 1.32 rules applied (import ordering, imported class names instead of FQCNs); no behaviour change.

## v2.1.0 - 2026-02-04

### Added
- **Test Suite:** 68 tests with 151 assertions (Unit + Feature tests)
- **Code Quality:** Laravel Pint integration with pre-commit hook
- `validatePayload(string $payload)` - Verify CRC16-CCITT checksum of generated payloads
- Form Request classes for API validation (`GeneratePromptPayRequest`, `PayloadPromptPayRequest`)
- Rate limiting on API endpoints (60 requests per minute)
- Decimal place validation for amounts (max 2 decimal places for Thai Baht)
- Empty identifier edge case handling

### Changed
- **PHP 8.5 Support:** Full compatibility with PHP 8.2 - 8.5
- **Laravel 12 Support:** Updated dependencies for Laravel 12.x
- Upgraded `endroid/qr-code` from v5 to v6 for PHP 8.5 compatibility
- Upgraded `orchestra/testbench` to v10 for testing
- Upgraded `phpunit/phpunit` to v12
- Updated Facade docblock with all public methods for better IDE support
- Improved input validation with max length constraints
- Enhanced API error responses

### Fixed
- PHP 8.5 deprecation warnings (PDO constants, QR code builder)

## v2.0.5 - 2026-02-02

### Changed
- Updated example page to show all supported identifier types (Mobile, National ID, Tax ID, e-Wallet)
- API `/promptpay/generate` now returns `type` field indicating identifier type
- Added PHPUnit 12.x support in composer.json

### Improved
- Example page now displays identifier type in results
- Added format hints below identifier input field

## v2.0.4 - 2026-02-02

### Fixed
- **QR Code Compliance:** Corrected PromptPay payload format to strictly follow BOT (Bank of Thailand) Thai QR Payment specification
- **Sub-tag Handling:** Fixed sub-tag usage per BOT spec - Mobile (01), National ID/Tax ID (02), e-Wallet (03)
- **Phone Number Format:** Accept 10-digit phone numbers without leading 0 (e.g., `812345678` → `0066812345678`)

### Added
- `validate(string $identifier)` - Validate identifier without generating QR code
- `validateAmount(?float $amount)` - Validate payment amount with proper range checking
- `getIdentifierType(string $identifier)` - Get identifier type ('mobile', 'tax_id', 'ewallet')
- `isMobileNumber(string $identifier)` - Check if valid Thai mobile (validates 06/08/09 prefix)
- `isNationalId(string $identifier)` - Check if valid National ID with checksum validation
- `isTaxId(string $identifier)` - Check if valid Tax ID
- `getSupportedFormats()` - Get list of all supported identifier formats with sub-tags

### Changed
- Improved README documentation with badges, validation examples, and supported formats table
- Enhanced error messages for invalid identifier formats
- Clarified that bank account numbers are NOT supported (BOT spec marks them as "reserved")

## v1.0.1 - 2025-10-10

### Changed
- Updated README badges to use GitHub license badge instead of Packagist
- Improved badge consistency and styling

## v1.0.0 - Initial Release

### Added
- Initial release
- Generate PromptPay QR codes for Thai phone numbers
- Generate PromptPay QR codes for Thai National ID
- Support for fixed amount payments
- Support for open amount (user enters amount)
- Returns QR code as data URI or binary PNG
- Built-in AJAX/API endpoints for dynamic generation
- Works with Axios, Fetch, Vue.js, React, and any frontend framework
- Beautiful example page included
- Laravel auto-discovery support
- Fully compliant with Thai PromptPay EMV QR Code specification
- Support for Laravel 10.x and 11.x
- Support for PHP 8.1+
