<?php

namespace Tests\Unit;

use App\Telegram\InviteQr;
use chillerlan\QRCode\QRCode;
use PHPUnit\Framework\TestCase;

class InviteQrTest extends TestCase
{
    public function test_png_is_a_square_image_large_enough_to_open_full_screen(): void
    {
        $size = getimagesizefromstring((new InviteQr)->png('https://t.me/zoe_bot'));

        $this->assertSame('image/png', $size['mime']);
        $this->assertSame($size[0], $size[1]);
        $this->assertGreaterThanOrEqual(640, $size[0]);
    }

    public function test_png_reads_back_as_the_link(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Reading a QR code needs GD.');
        }

        $this->assertSame('https://t.me/zoe_bot', (string) (new QRCode)->readFromBlob((new InviteQr)->png('https://t.me/zoe_bot')));
    }
}
