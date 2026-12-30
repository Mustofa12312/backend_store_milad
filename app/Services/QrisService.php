<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Setting;
use App\Support\Qris;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

class QrisService
{
    /** Phone photos are shrunk to these sizes: decoding is memory hungry and some sizes read better. */
    private const DECODE_SIZES = [1000, 700, 1400, 450];

    private const MAX_PIXELS = 25_000_000;

    /** A QRIS exists, either as an image or as a readable code. */
    public function isConfigured(): bool
    {
        return filled(Setting::getValue('qris_image_path')) || filled(Setting::getValue('qris_payload'));
    }

    /** Buyers may only use QRIS when it is configured and switched on. */
    public function isEnabled(): bool
    {
        return $this->isConfigured()
            && filter_var(Setting::getValue('qris_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
    }

    public function isDynamic(): bool
    {
        return filled(Setting::getValue('qris_payload'));
    }

    public function imageUrl(): ?string
    {
        $path = Setting::getValue('qris_image_path');

        return $path ? Storage::disk('public')->url($path) : null;
    }

    /** @return array<string, mixed> shared by the admin endpoints */
    public function adminState(): array
    {
        return [
            'qris_configured' => $this->isConfigured(),
            'qris_enabled' => $this->isEnabled(),
            'qris_dynamic' => $this->isDynamic(),
            'qris_image_url' => $this->imageUrl(),
            'qris_merchant_name' => (string) Setting::getValue('qris_merchant_name', ''),
        ];
    }

    /** @throws InvalidArgumentException when the code is not a usable static QRIS */
    public function savePayload(string $payload): void
    {
        $tags = Qris::parseStatic($payload);

        Setting::setValue('qris_payload', $payload, 'payment');
        if (! empty($tags['59'])) {
            Setting::setValue('qris_merchant_name', trim($tags['59']), 'payment');
        }
    }

    /**
     * QR for one unpaid order, with the exact invoice total locked in.
     *
     * @return array{amount: int, merchant_name: string, image: string}|null
     */
    public function forOrder(Order $order): ?array
    {
        $amount = (int) round((float) $order->grand_total);

        if (
            $amount <= 0
            || $order->order_status !== OrderStatus::PENDING_PAYMENT
            || ! in_array($order->payment_status, [PaymentStatus::UNPAID, PaymentStatus::REJECTED], true)
            || ! $this->isEnabled()
            || ! $this->isDynamic()
        ) {
            return null;
        }

        try {
            $static = (string) Setting::getValue('qris_payload');

            return [
                'amount' => $amount,
                'merchant_name' => trim(Qris::parseStatic($static)['59'] ?? ''),
                'image' => $this->renderPng(Qris::withAmount($static, $amount)),
            ];
        } catch (Throwable $e) {
            // The order page must still load with the bank transfer instructions.
            report($e);

            return null;
        }
    }

    /** Text inside the QR image, or null when it cannot be read. */
    public function decodeImage(string $path): ?string
    {
        $info = @getimagesize($path);
        if (! $info || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        $source = @imagecreatefromstring((string) file_get_contents($path));
        if (! $source) {
            return null;
        }

        $longest = max(imagesx($source), imagesy($source));

        foreach (self::DECODE_SIZES as $size) {
            $scale = min(1, $size / $longest);
            $width = max(1, (int) round(imagesx($source) * $scale));
            $height = max(1, (int) round(imagesy($source) * $scale));

            // White background so transparent PNGs stay readable.
            $canvas = imagecreatetruecolor($width, $height);
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

            ob_start();
            imagepng($canvas);
            $png = (string) ob_get_clean();

            try {
                $text = trim((string) (new QRCode)->readFromBlob($png));
                if ($text !== '') {
                    return $text;
                }
            } catch (Throwable) {
                // Not readable at this size, try the next one.
            }
        }

        return null;
    }

    /** PNG, so buyers on a phone can save it and open it from their banking app's gallery. */
    private function renderPng(string $payload): string
    {
        return (new QRCode(new QROptions([
            'outputType' => QRCode::OUTPUT_IMAGE_PNG,
            'scale' => 10,
            'eccLevel' => QRCode::ECC_M,
            'outputBase64' => true,
        ])))->render($payload);
    }
}
