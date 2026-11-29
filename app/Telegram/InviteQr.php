<?php

namespace App\Telegram;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** QR code of the bot link as a PNG made without GD: it is built only once, so the image does not need an extension. */
final class InviteQr
{
    /** Minimal width in pixels, so that the code stays sharp when opened full screen. */
    private const WIDTH = 640;

    public function png(string $link): string
    {
        $options = new QROptions(['eccLevel' => EccLevel::M, 'addQuietzone' => true, 'quietzoneSize' => 4]);
        $matrix = (new QRCode($options))->addByteSegment($link)->getQRMatrix();
        $size = $matrix->getSize();
        $scale = (int) ceil(self::WIDTH / $size);
        $width = $size * $scale;
        $rows = '';

        for ($y = 0; $y < $size; $y++) {
            $bits = '';
            for ($x = 0; $x < $size; $x++) {
                // In a 1-bit grayscale PNG 1 is white.
                $bits .= str_repeat($matrix->check($x, $y) ? '0' : '1', $scale);
            }
            $bits = str_pad($bits, (int) ceil($width / 8) * 8, '1');
            $row = "\0".implode('', array_map(fn (string $byte) => chr(bindec($byte)), str_split($bits, 8)));
            $rows .= str_repeat($row, $scale);
        }

        return "\x89PNG\r\n\x1a\n"
            .$this->chunk('IHDR', pack('NNCCCCC', $width, $width, 1, 0, 0, 0, 0))
            .$this->chunk('IDAT', (string) gzcompress($rows, 9))
            .$this->chunk('IEND', '');
    }

    private function chunk(string $type, string $data): string
    {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    }
}
