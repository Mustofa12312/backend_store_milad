<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\OrderService;
use App\Services\QrisService;
use App\Support\Qris;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class QrisTest extends TestCase
{
    use RefreshDatabase;

    /** Build a payload with an independent CRC implementation, so Qris is not tested against itself. */
    private function payload(array $override = []): string
    {
        $account = '0016COM.EXAMPLE.WWW'; // sub-tags are opaque to us
        $tags = array_filter(array_replace([
            '00' => '01', '01' => '11', '26' => $account, '52' => '5399', '53' => '360',
            '58' => 'ID', '59' => 'TOKO UJI MILAD', '60' => 'PAMEKASAN', '61' => '69351',
        ], $override), fn ($v) => $v !== null);
        ksort($tags, SORT_STRING);

        $body = '';
        foreach ($tags as $tag => $value) {
            $body .= str_pad((string) $tag, 2, '0', STR_PAD_LEFT).str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;
        }

        return $this->sign($body.'6304');
    }

    private function sign(string $body): string
    {
        $crc = 0xFFFF;
        for ($i = 0; $i < strlen($body); $i++) {
            $x = (($crc >> 8) ^ ord($body[$i])) & 0xFF;
            $x ^= $x >> 4;
            $crc = (($crc << 8) ^ ($x << 12) ^ ($x << 5) ^ $x) & 0xFFFF;
        }

        return $body.sprintf('%04X', $crc);
    }

    /** QR on a larger poster, like the printed sheets merchants receive. */
    private function poster(string $text): UploadedFile
    {
        $png = (new QRCode(new QROptions([
            'outputType' => QRCode::OUTPUT_IMAGE_PNG, 'outputBase64' => false, 'scale' => 12, 'eccLevel' => QRCode::ECC_M,
        ])))->render($text);
        $qr = imagecreatefromstring($png);
        $poster = imagecreatetruecolor(1600, 2300);
        imagefill($poster, 0, 0, imagecolorallocate($poster, 255, 255, 255));
        imagefilledrectangle($poster, 0, 0, 1600, 260, imagecolorallocate($poster, 200, 30, 40));
        imagestring($poster, 5, 600, 320, 'QRIS TOKO UJI MILAD', imagecolorallocate($poster, 0, 0, 0));
        imagecopyresampled($poster, $qr, 300, 600, 0, 0, 1000, 1000, imagesx($qr), imagesy($qr));
        $path = tempnam(sys_get_temp_dir(), 'qris').'.jpg';
        imagejpeg($poster, $path, 80);

        return new UploadedFile($path, 'qris.jpg', 'image/jpeg', null, true);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::SUPER_ADMIN, 'is_active' => true]);
    }

    private function checkout(string $method = 'qris')
    {
        $category = Category::query()->firstOrCreate(['slug' => 'c'], ['name' => 'C', 'is_active' => true]);
        $product = Product::query()->firstOrCreate(['sku' => 'S1'], [
            'category_id' => $category->id, 'name' => 'Kaos', 'slug' => 'kaos', 'description' => 'd',
            'price' => 87500, 'stock' => 50, 'is_active' => true,
        ]);

        return $this->postJson('/api/v1/checkout', [
            'customer' => ['name' => 'Zaid', 'phone' => '081311223344'],
            'fulfillment_method' => 'pickup',
            'payment_method' => $method,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);
    }

    private function readSvg(string $dataUri): string
    {
        // Rebuild a bitmap from the SVG path modules to prove the rendered code scans.
        $svg = base64_decode(explode(',', $dataUri, 2)[1]);
        preg_match('/viewBox="0 0 (\d+) \d+"/', $svg, $box);
        $scale = 8;
        $size = (int) $box[1] * $scale;
        $img = imagecreatetruecolor($size, $size);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        $black = imagecolorallocate($img, 0, 0, 0);
        preg_match_all('/<path class="([^"]*)" d="([^"]*)"/', $svg, $paths, PREG_SET_ORDER);
        $this->assertNotEmpty($paths);
        foreach ($paths as $path) {
            if (! str_contains(" {$path[1]} ", ' dark ')) {
                continue;
            }
            preg_match_all('/M(\d+) (\d+)/', $path[2], $cells, PREG_SET_ORDER);
            foreach ($cells as [, $x, $y]) {
                imagefilledrectangle($img, $x * $scale, $y * $scale, ($x + 1) * $scale - 1, ($y + 1) * $scale - 1, $black);
            }
        }
        ob_start();
        imagepng($img);

        return (string) (new QRCode)->readFromBlob(ob_get_clean());
    }

    public function test_static_payload_becomes_dynamic_with_amount_and_valid_checksum(): void
    {
        $expected = $this->payload(['01' => '12', '54' => '175000']);

        $this->assertSame($expected, Qris::withAmount($this->payload(), 175000));
        // Tip prompts are dropped so the paid amount always equals the invoice.
        $this->assertSame($expected, Qris::withAmount($this->payload(['55' => '01']), 175000));
    }

    public function test_invalid_codes_are_refused(): void
    {
        $good = $this->payload();
        $bad = [
            'https://example.com',
            substr($good, 0, -6),
            substr_replace($good, 'X', 40, 1),
            $this->payload(['53' => '840']),
            $this->payload(['01' => '12', '54' => '1000']),
        ];

        foreach ($bad as $payload) {
            try {
                Qris::parseStatic($payload);
                $this->fail("Accepted: {$payload}");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_qris_is_unavailable_until_uploaded_and_can_be_switched_off(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin(), 'sanctum');

        $this->getJson('/api/v1/store-config')->assertJsonPath('data.qris_enabled', false);
        $this->checkout()->assertStatus(422)->assertJsonValidationErrors('payment_method');
        $this->patchJson('/api/v1/admin/settings', ['qris_enabled' => true])->assertStatus(422);

        $this->postJson('/api/v1/admin/settings/qris-image', ['qris_image' => $this->poster($this->payload())])
            ->assertOk()
            ->assertJsonPath('data.qris_enabled', true)
            ->assertJsonPath('data.qris_dynamic', true)
            ->assertJsonPath('data.qris_merchant_name', 'TOKO UJI MILAD');
        $this->getJson('/api/v1/store-config')->assertJsonPath('data.qris_enabled', true);

        $order = $this->checkout()->assertCreated()->assertJsonPath('data.order.qris.amount', 175000);
        $this->assertSame(
            $this->payload(['01' => '12', '54' => '175000']),
            $this->readSvg($order->json('data.order.qris.image'))
        );

        $this->patchJson('/api/v1/admin/settings', ['qris_enabled' => false])->assertOk();
        $this->getJson('/api/v1/store-config')
            ->assertJsonPath('data.qris_enabled', false)
            ->assertJsonPath('data.qris_image_url', null);
        $this->checkout()->assertStatus(422);
        $this->checkout('bank_transfer')->assertCreated()->assertJsonPath('data.order.qris', null);
    }

    public function test_unreadable_upload_never_keeps_the_previous_account(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin(), 'sanctum');
        $this->putJson('/api/v1/admin/settings/qris-payload', ['qris_payload' => $this->payload()])
            ->assertOk()->assertJsonPath('data.qris_dynamic', true);

        $this->postJson('/api/v1/admin/settings/qris-image', ['qris_image' => $this->poster('https://example.com')])
            ->assertStatus(422);
        $this->assertTrue(app(QrisService::class)->isDynamic());

        $this->postJson('/api/v1/admin/settings/qris-image', ['qris_image' => UploadedFile::fake()->image('blank.png', 500, 500)])
            ->assertOk()->assertJsonPath('data.qris_dynamic', false)->assertJsonPath('data.qris_enabled', true);
        $this->assertSame('', Setting::getValue('qris_payload'));
    }

    public function test_closed_orders_do_not_expose_a_qr(): void
    {
        app(QrisService::class)->savePayload($this->payload());
        $number = $this->checkout()->assertCreated()->json('data.order_number');
        $order = Order::query()->where('order_number', $number)->firstOrFail();
        $this->assertNotNull(app(QrisService::class)->forOrder($order));

        app(OrderService::class)->updateStatus($order, OrderStatus::CANCELLED);
        $this->assertNull(app(QrisService::class)->forOrder($order->fresh()));
    }

    public function test_only_super_admin_can_change_the_qris_code(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN_KEUANGAN, 'is_active' => true]), 'sanctum');
        $this->putJson('/api/v1/admin/settings/qris-payload', ['qris_payload' => $this->payload()])->assertForbidden();
    }
}
