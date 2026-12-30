<?php
declare(strict_types=1);

namespace App\Libraries;

/**
 * Pure-PHP PDF 1.4 Document Generator (Zero Composer / External Dependencies).
 * Produces valid, standards-compliant PDF files for Invoices, Packing Slips & P&L Statements.
 */
class SimplePdf
{
    private float $pageWidth = 595.28;  // A4 width in pt
    private float $pageHeight = 841.89; // A4 height in pt
    private float $margin = 40.0;
    private float $y = 40.0;
    private array $pages = [];
    private int $currentPage = -1;

    public function __construct()
    {
        $this->addPage();
    }

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->currentPage = count($this->pages) - 1;
        $this->y = $this->margin;
    }

    public function y(): float
    {
        return $this->y;
    }

    public function setY(float $y): void
    {
        $this->y = $y;
    }

    public function ensureSpace(float $height): void
    {
        if ($this->y + $height > $this->pageHeight - $this->margin - 20) {
            $this->addPage();
        }
    }

    private function pdfY(float $topY): float
    {
        return $this->pageHeight - $topY;
    }

    private function writeStream(string $cmd): void
    {
        $this->pages[$this->currentPage] .= $cmd . "\n";
    }

    private function cleanText(string $text): string
    {
        $map = [
            '•' => '-', '·' => '-', '—' => '--', '–' => '-', '€' => 'EUR ',
            '£' => 'GBP ', '¥' => 'JPY ', '’' => "'", '‘' => "'", '“' => '"', '”' => '"',
            '…' => '...', '×' => 'x', '−' => '-', '→' => '->',
        ];
        $text = strtr($text, $map);
        if (function_exists('iconv')) {
            $conv = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
            if ($conv !== false) {
                $text = $conv;
            }
        }
        $text = preg_replace('/[^\x20-\x7E\xA0-\xFF]/', '', $text) ?? '';
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    public function rect(float $x, float $y, float $w, float $h, ?array $fillRgb = null, ?array $strokeRgb = null, float $lineWidth = 0.6): void
    {
        $this->writeStream('q');
        $this->writeStream(sprintf('%.2F w', $lineWidth));
        if ($fillRgb) {
            $this->writeStream(sprintf('%.3F %.3F %.3F rg', $fillRgb[0] / 255, $fillRgb[1] / 255, $fillRgb[2] / 255));
        }
        if ($strokeRgb) {
            $this->writeStream(sprintf('%.3F %.3F %.3F RG', $strokeRgb[0] / 255, $strokeRgb[1] / 255, $strokeRgb[2] / 255));
        }
        $op = $fillRgb && $strokeRgb ? 'B' : ($fillRgb ? 'f' : 'S');
        $this->writeStream(sprintf('%.2F %.2F %.2F %.2F re %s', $x, $this->pdfY($y + $h), $w, $h, $op));
        $this->writeStream('Q');
    }

    public function line(float $x1, float $y1, float $x2, float $y2, array $rgb = [196, 164, 106], float $width = 0.6): void
    {
        $this->writeStream('q');
        $this->writeStream(sprintf('%.2F w %.3F %.3F %.3F RG', $width, $rgb[0] / 255, $rgb[1] / 255, $rgb[2] / 255));
        $this->writeStream(sprintf('%.2F %.2F m %.2F %.2F l S', $x1, $this->pdfY($y1), $x2, $this->pdfY($y2)));
        $this->writeStream('Q');
    }

    public function text(float $x, float $y, string $text, float $size = 10, bool $bold = false, array $rgb = [25, 28, 27], string $align = 'L', float $boxWidth = 0): void
    {
        $font = $bold ? 'F2' : 'F1';
        $safe = $this->cleanText($text);
        $drawX = $x;
        if ($align !== 'L' && $boxWidth > 0) {
            $approxWidth = strlen($safe) * ($size * ($bold ? 0.54 : 0.50));
            if ($align === 'R') {
                $drawX = max($x, $x + $boxWidth - $approxWidth);
            } elseif ($align === 'C') {
                $drawX = $x + max(0.0, ($boxWidth - $approxWidth) / 2);
            }
        }
        $this->writeStream('q');
        $this->writeStream(sprintf('BT /%s %.2F Tf %.3F %.3F %.3F rg 1 0 0 1 %.2F %.2F Tm (%s) Tj ET',
            $font, $size, $rgb[0] / 255, $rgb[1] / 255, $rgb[2] / 255, $drawX, $this->pdfY($y + $size * 0.85), $safe
        ));
        $this->writeStream('Q');
    }

    public function brandHeader(string $docTitle, string $docSubtitle, string $rightMeta = ''): void
    {
        $w = $this->pageWidth - ($this->margin * 2);
        $this->rect($this->margin, $this->y, $w, 64, [12, 14, 13], [196, 164, 106], 1.0);
        $this->text($this->margin + 16, $this->y + 14, 'WOODLAND BLADE', 15, true, [196, 164, 106]);
        $this->text($this->margin + 16, $this->y + 34, 'HANDCRAFTED DAMASCUS STEEL ATELIER  |  woodlandblade.com', 8, false, [170, 178, 180]);
        $this->text($this->margin + 16, $this->y + 14, $docTitle, 13, true, [242, 237, 228], 'R', $w - 32);
        $this->text($this->margin + 16, $this->y + 32, $docSubtitle, 8.5, false, [196, 164, 106], 'R', $w - 32);
        if ($rightMeta !== '') {
            $this->text($this->margin + 16, $this->y + 45, $rightMeta, 8, false, [170, 178, 180], 'R', $w - 32);
        }
        $this->y += 78;
    }

    public function sectionHeading(string $title): void
    {
        $this->ensureSpace(26);
        $this->text($this->margin, $this->y, strtoupper($title), 9.5, true, [24, 58, 44]);
        $this->line($this->margin, $this->y + 14, $this->pageWidth - $this->margin, $this->y + 14, [196, 164, 106], 0.8);
        $this->y += 22;
    }

    public function keyValueRow(string $label, string $value, bool $bold = false, bool $shade = false): void
    {
        $this->ensureSpace(18);
        $w = $this->pageWidth - ($this->margin * 2);
        if ($shade) {
            $this->rect($this->margin, $this->y - 2, $w, 17, [246, 244, 239]);
        }
        $this->text($this->margin + 6, $this->y + 2, $label, 9, $bold, [45, 50, 48]);
        $this->text($this->margin + 6, $this->y + 2, $value, 9, $bold, $bold ? [12, 14, 13] : [45, 50, 48], 'R', $w - 12);
        $this->y += 17;
    }

    /**
     * @param array $columns [['label' => string, 'width' => float, 'align' => 'L'|'R'|'C']]
     * @param array $rows array of indexed arrays matching $columns
     */
    public function table(array $columns, array $rows): void
    {
        $this->ensureSpace(40);
        $totalW = array_sum(array_column($columns, 'width'));
        $x = $this->margin;
        $this->rect($x, $this->y, $totalW, 20, [24, 58, 44]);
        $cx = $x;
        foreach ($columns as $col) {
            $this->text($cx + 5, $this->y + 5, (string) $col['label'], 8.5, true, [242, 237, 228], $col['align'] ?? 'L', (float) $col['width'] - 10);
            $cx += (float) $col['width'];
        }
        $this->y += 20;

        foreach ($rows as $idx => $row) {
            $this->ensureSpace(20);
            if ($idx % 2 === 1) {
                $this->rect($x, $this->y, $totalW, 18, [248, 246, 242]);
            }
            $cx = $x;
            foreach ($columns as $cIdx => $col) {
                $val = (string) ($row[$cIdx] ?? '');
                $maxChars = max(8, (int) floor(((float) $col['width'] - 10) / 4.8));
                if (strlen($val) > $maxChars) {
                    $val = substr($val, 0, $maxChars - 2) . '..';
                }
                $this->text($cx + 5, $this->y + 4, $val, 8.5, false, [30, 34, 32], $col['align'] ?? 'L', (float) $col['width'] - 10);
                $cx += (float) $col['width'];
            }
            $this->line($x, $this->y + 18, $x + $totalW, $this->y + 18, [226, 222, 214], 0.4);
            $this->y += 18;
        }
        $this->y += 10;
    }

    public function output(): string
    {
        $objects = [];
        // 1: Catalog, 2: Pages, 3: Font Helvetica, 4: Font Helvetica-Bold
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        $pageKids = [];
        $nextId = 5;
        $totalPages = count($this->pages);

        foreach ($this->pages as $idx => $stream) {
            // Add subtle page footer
            $footerCmd = sprintf(
                "q BT /F1 8 Tf 0.55 0.55 0.55 rg 1 0 0 1 %.2F 22 Tm (Woodland Blade - Confidential Commercial Document   |   Page %d of %d) Tj ET Q\n",
                $this->margin,
                $idx + 1,
                $totalPages
            );
            $fullStream = $stream . $footerCmd;
            $contentId = $nextId++;
            $pageId = $nextId++;

            $objects[$contentId] = "<< /Length " . strlen($fullStream) . " >>\nstream\n" . $fullStream . "endstream";
            $objects[$pageId] = sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>",
                $this->pageWidth,
                $this->pageHeight,
                $contentId
            );
            $pageKids[] = $pageId . ' 0 R';
        }

        $objects[2] = "<< /Type /Pages /Kids [ " . implode(' ', $pageKids) . " ] /Count " . count($pageKids) . " >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}

