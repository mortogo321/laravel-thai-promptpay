<?php

namespace Mortogo321\LaravelThaiPromptPay\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use InvalidArgumentException;
use Mortogo321\LaravelThaiPromptPay\Http\Requests\GeneratePromptPayRequest;
use Mortogo321\LaravelThaiPromptPay\Http\Requests\PayloadPromptPayRequest;
use Mortogo321\LaravelThaiPromptPay\PromptPayQR;

class PromptPayController extends Controller
{
    protected PromptPayQR $promptPay;

    public function __construct(PromptPayQR $promptPay)
    {
        $this->promptPay = $promptPay;
    }

    /**
     * Generate PromptPay QR code
     */
    public function generate(GeneratePromptPayRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $identifier = $this->identifier($validated);

        try {
            $qrCode = $this->promptPay->generateQRCode(
                $identifier,
                $validated['amount'] ?? null,
                $validated['size'] ?? null
            );

            $identifierType = $this->promptPay->getIdentifierType($identifier);

            return response()->json([
                'success' => true,
                'qr_code' => $qrCode,
                'identifier' => $identifier,
                'type' => $identifierType,
                'amount' => $validated['amount'] ?? null,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Generate PromptPay payload string only
     */
    public function payload(PayloadPromptPayRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $identifier = $this->identifier($validated);

        try {
            $payload = $this->promptPay->generatePayload(
                $identifier,
                $validated['amount'] ?? null
            );

            return response()->json([
                'success' => true,
                'payload' => $payload,
                'identifier' => $identifier,
                'amount' => $validated['amount'] ?? null,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Download PromptPay QR code as PNG
     */
    public function download(GeneratePromptPayRequest $request): Response|JsonResponse
    {
        $validated = $request->validated();
        $identifier = $this->identifier($validated);

        try {
            $binary = $this->promptPay->generateQRCodeBinary(
                $identifier,
                $validated['amount'] ?? null,
                $validated['size'] ?? null
            );

            $filename = 'promptpay-' . uniqid() . '.png';

            return response($binary)
                ->header('Content-Type', 'image/png')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * The identifier from the request, or the configured default.
     *
     * @param  array<string, mixed>  $validated
     */
    private function identifier(array $validated): ?string
    {
        return $validated['identifier'] ?? config('promptpay.default_identifier');
    }
}
