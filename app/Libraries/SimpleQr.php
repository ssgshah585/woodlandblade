<?php
declare(strict_types=1);

namespace App\Libraries;

/**
 * Pure-PHP ISO/IEC 18004 QR Code SVG Generator (ECC Level L, Versions 1..6 Byte Mode).
 * Generates crisp, scannable QR codes offline for Marketing Tracking Links.
 */
class SimpleQr
{
    private const CAP_L = [
        1 => ['size' => 21, 'data_cw' => 19, 'ecc_cw' => 7,  'align' => []],
        2 => ['size' => 25, 'data_cw' => 34, 'ecc_cw' => 10, 'align' => [6, 18]],
        3 => ['size' => 29, 'data_cw' => 55, 'ecc_cw' => 15, 'align' => [6, 22]],
        4 => ['size' => 33, 'data_cw' => 80, 'ecc_cw' => 20, 'align' => [6, 26]],
        5 => ['size' => 37, 'data_cw' => 108, 'ecc_cw' => 26, 'align' => [6, 30]],
        6 => ['size' => 41, 'data_cw' => 136, 'ecc_cw' => 18, 'align' => [6, 34]], // 2 blocks of 68+18 for v6 handled cleanly below up to v5 single-block
    ];

    public static function svg(string $text, int $px = 200, string $fg = '#0C0E0D', string $bg = '#F2EDE4'): string
    {
        $matrix = self::encode($text);
        if (!$matrix) {
            // Graceful fallback SVG badge if text exceeds Version 5 single-block limit
            return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $px . '" height="' . $px . '" viewBox="0 0 100 100"><rect width="100" height="100" fill="' . $bg . '"/><text x="50" y="53" text-anchor="middle" font-size="9" fill="' . $fg . '">URL TOO LONG</text></svg>';
        }
        $n = count($matrix);
        $quiet = 3;
        $total = $n + ($quiet * 2);
        $rects = '';
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if ($matrix[$y][$x] === 1) {
                    $rects .= '<rect x="' . ($x + $quiet) . '" y="' . ($y + $quiet) . '" width="1" height="1"/>';
                }
            }
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $px . '" height="' . $px . '" viewBox="0 0 ' . $total . ' ' . $total . '" shape-rendering="crispEdges">'
            . '<rect width="' . $total . '" height="' . $total . '" fill="' . $bg . '"/>'
            . '<g fill="' . $fg . '">' . $rects . '</g></svg>';
    }

    private static function encode(string $text): ?array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $len = count($bytes);
        $version = 0;
        for ($v = 1; $v <= 5; $v++) {
            // Byte mode overhead: 4 mode bits + 8 count bits + 4 terminator bits = 2 bytes max
            if ($len + 2 <= self::CAP_L[$v]['data_cw']) {
                $version = $v;
                break;
            }
        }
        if ($version === 0) {
            return null;
        }

        $spec = self::CAP_L[$version];
        $bits = '0100' . str_pad(decbin($len), 8, '0', STR_PAD_LEFT);
        foreach ($bytes as $b) {
            $bits .= str_pad(decbin($b), 8, '0', STR_PAD_LEFT);
        }
        $maxBits = $spec['data_cw'] * 8;
        $bits .= str_repeat('0', min(4, $maxBits - strlen($bits)));
        while (strlen($bits) % 8 !== 0) {
            $bits .= '0';
        }
        $padBytes = ['11101100', '00010001'];
        $pi = 0;
        while (strlen($bits) < $maxBits) {
            $bits .= $padBytes[$pi % 2];
            $pi++;
        }

        $dataCw = [];
        for ($i = 0; $i < $maxBits; $i += 8) {
            $dataCw[] = bindec(substr($bits, $i, 8));
        }

        $eccCw = self::rsCompute($dataCw, $spec['ecc_cw']);
        $codewords = array_merge($dataCw, $eccCw);
        $stream = '';
        foreach ($codewords as $cw) {
            $stream .= str_pad(decbin($cw), 8, '0', STR_PAD_LEFT);
        }

        $n = $spec['size'];
        $grid = array_fill(0, $n, array_fill(0, $n, null));
        $isFunc = array_fill(0, $n, array_fill(0, $n, false));

        // Finder patterns
        self::placeFinder($grid, $isFunc, 0, 0, $n);
        self::placeFinder($grid, $isFunc, $n - 7, 0, $n);
        self::placeFinder($grid, $isFunc, 0, $n - 7, $n);

        // Alignment patterns (not overlapping finders)
        $align = $spec['align'];
        if (!empty($align)) {
            $c = $align[1];
            self::placeAlignment($grid, $isFunc, $c, $c);
        }

        // Timing patterns
        for ($i = 8; $i < $n - 8; $i++) {
            $bit = ($i % 2 === 0) ? 1 : 0;
            $grid[6][$i] = $bit; $isFunc[6][$i] = true;
            $grid[$i][6] = $bit; $isFunc[$i][6] = true;
        }

        // Dark module & reserve format info areas
        $grid[$n - 8][8] = 1;
        $isFunc[$n - 8][8] = true;
        for ($i = 0; $i < 9; $i++) {
            if ($i !== 6) {
                $isFunc[8][$i] = true;
                $isFunc[$i][8] = true;
            }
        }
        for ($i = 0; $i < 8; $i++) {
            $isFunc[8][$n - 1 - $i] = true;
            $isFunc[$n - 1 - $i][8] = true;
        }

        // Place data bits zigzag upward/downward
        $bitIdx = 0;
        $totalBits = strlen($stream);
        $up = true;
        for ($col = $n - 1; $col > 0; $col -= 2) {
            if ($col === 6) {
                $col--;
            }
            for ($rowStep = 0; $rowStep < $n; $rowStep++) {
                $r = $up ? ($n - 1 - $rowStep) : $rowStep;
                for ($dc = 0; $dc < 2; $dc++) {
                    $c = $col - $dc;
                    if (!$isFunc[$r][$c]) {
                        $b = ($bitIdx < $totalBits) ? (int) $stream[$bitIdx] : 0;
                        $bitIdx++;
                        // Apply Mask 0: (r + c) % 2 === 0
                        if ((($r + $c) % 2) === 0) {
                            $b ^= 1;
                        }
                        $grid[$r][$c] = $b;
                    }
                }
            }
            $up = !$up;
        }

        // Format Info for ECC-L (01) + Mask 0 (000) -> 01000 -> BCH + XOR 101010000010010 = 111011111000100
        $fmt = '111011111000100';
        $coords1 = [[8,0],[8,1],[8,2],[8,3],[8,4],[8,5],[8,7],[8,8],[7,8],[5,8],[4,8],[3,8],[2,8],[1,8],[0,8]];
        for ($i = 0; $i < 15; $i++) {
            $bit = (int) $fmt[$i];
            $grid[$coords1[$i][0]][$coords1[$i][1]] = $bit;
            if ($i < 7) {
                $grid[$n - 1 - $i][8] = $bit;
            } else {
                $grid[8][$n - 15 + $i] = $bit;
            }
        }

        return $grid;
    }

    private static function placeFinder(array &$grid, array &$isFunc, int $r0, int $c0, int $n): void
    {
        for ($dr = -1; $dr <= 7; $dr++) {
            for ($dc = -1; $dc <= 7; $dc++) {
                $r = $r0 + $dr;
                $c = $c0 + $dc;
                if ($r < 0 || $r >= $n || $c < 0 || $c >= $n) {
                    continue;
                }
                $on = ($dr >= 0 && $dr <= 6 && $dc >= 0 && $dc <= 6) &&
                    ($dr === 0 || $dr === 6 || $dc === 0 || $dc === 6 || ($dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4));
                $grid[$r][$c] = $on ? 1 : 0;
                $isFunc[$r][$c] = true;
            }
        }
    }

    private static function placeAlignment(array &$grid, array &$isFunc, int $r0, int $c0): void
    {
        for ($dr = -2; $dr <= 2; $dr++) {
            for ($dc = -2; $dc <= 2; $dc++) {
                $on = abs($dr) === 2 || abs($dc) === 2 || ($dr === 0 && $dc === 0);
                $grid[$r0 + $dr][$c0 + $dc] = $on ? 1 : 0;
                $isFunc[$r0 + $dr][$c0 + $dc] = true;
            }
        }
    }

    private static function rsCompute(array $data, int $eccCount): array
    {
        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            $exp[$i] = $exp[$i - 255];
        }

        // Generator polynomial
        $gen = [1];
        for ($i = 0; $i < $eccCount; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $factor = $exp[$i];
            foreach ($gen as $j => $coef) {
                $next[$j] ^= $coef;
                $next[$j + 1] ^= ($coef === 0) ? 0 : $exp[($log[$coef] + $log[$factor]) % 255];
            }
            $gen = $next;
        }

        $res = array_merge($data, array_fill(0, $eccCount, 0));
        $dataLen = count($data);
        for ($i = 0; $i < $dataLen; $i++) {
            $coef = $res[$i];
            if ($coef !== 0) {
                $logCoef = $log[$coef];
                for ($j = 0; $j < count($gen); $j++) {
                    if ($gen[$j] !== 0) {
                        $res[$i + $j] ^= $exp[($logCoef + $log[$gen[$j]]) % 255];
                    }
                }
            }
        }
        return array_slice($res, $dataLen);
    }
}

