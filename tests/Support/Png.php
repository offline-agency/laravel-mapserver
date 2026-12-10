<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Tests\Support;

/**
 * Minimal decoder for 8-bit, non-interlaced RGB/RGBA PNG images, so that the
 * rendering tests can check pixels without depending on ext-gd.
 */
final readonly class Png
{
    /**
     * @param  list<string>  $rows  unfiltered scanlines
     */
    private function __construct(
        public int $width,
        public int $height,
        private int $channels,
        private array $rows,
    ) {}

    public static function decode(string $bytes): self
    {
        if (! str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            throw new \InvalidArgumentException('Not a PNG image.');
        }

        $offset = 8;
        $idat = '';
        $header = null;

        while ($offset < strlen($bytes)) {
            /** @var array{1: int} $length */
            $length = unpack('N', substr($bytes, $offset, 4));
            $type = substr($bytes, $offset + 4, 4);
            $data = substr($bytes, $offset + 8, $length[1]);
            $offset += 12 + $length[1];

            if ($type === 'IHDR') {
                /** @var array{width: int, height: int, depth: int, color: int, interlace: int} $header */
                $header = unpack('Nwidth/Nheight/Cdepth/Ccolor/Ccompression/Cfilter/Cinterlace', $data);
            } elseif ($type === 'IDAT') {
                $idat .= $data;
            } elseif ($type === 'IEND') {
                break;
            }
        }

        if ($header === null || $header['depth'] !== 8 || $header['interlace'] !== 0 || ! in_array($header['color'], [2, 6], true)) {
            throw new \InvalidArgumentException('Only 8-bit non-interlaced RGB/RGBA PNG images are supported.');
        }

        $channels = $header['color'] === 6 ? 4 : 3;
        $stride = $header['width'] * $channels;
        $raw = (string) gzuncompress($idat);
        $rows = [];
        $previous = str_repeat("\0", $stride);

        for ($y = 0; $y < $header['height']; $y++) {
            $filter = ord($raw[$y * ($stride + 1)]);
            $line = substr($raw, $y * ($stride + 1) + 1, $stride);
            $out = '';

            for ($i = 0; $i < $stride; $i++) {
                $a = $i >= $channels ? ord($out[$i - $channels]) : 0;
                $b = ord($previous[$i]);
                $c = $i >= $channels ? ord($previous[$i - $channels]) : 0;
                $x = ord($line[$i]);
                $value = match ($filter) {
                    0 => $x,
                    1 => $x + $a,
                    2 => $x + $b,
                    3 => $x + intdiv($a + $b, 2),
                    4 => $x + self::paeth($a, $b, $c),
                    default => throw new \InvalidArgumentException("Unknown PNG filter {$filter}."),
                };
                $out .= chr($value & 0xFF);
            }

            $rows[] = $out;
            $previous = $out;
        }

        return new self($header['width'], $header['height'], $channels, $rows);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    public function rgb(int $x, int $y): array
    {
        $offset = $x * $this->channels;
        $row = $this->rows[$y];

        return [ord($row[$offset]), ord($row[$offset + 1]), ord($row[$offset + 2])];
    }

    private static function paeth(int $a, int $b, int $c): int
    {
        $p = $a + $b - $c;
        $pa = abs($p - $a);
        $pb = abs($p - $b);
        $pc = abs($p - $c);

        return ($pa <= $pb && $pa <= $pc) ? $a : ($pb <= $pc ? $b : $c);
    }
}
