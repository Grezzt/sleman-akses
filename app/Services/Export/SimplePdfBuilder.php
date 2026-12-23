<?php

namespace App\Services\Export;

class SimplePdfBuilder
{
    private const PAGE_WIDTH = 595.0;
    private const PAGE_HEIGHT = 842.0;
    private const MARGIN = 40.0;

    /** @var array<int, string> */
    private array $pages = [];

    private int $currentPage = -1;

    private float $y = 0.0;

    public function __construct()
    {
        $this->addPage();
    }

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->currentPage = count($this->pages) - 1;
        $this->y = self::PAGE_HEIGHT - self::MARGIN;
    }

    public function getY(): float
    {
        return $this->y;
    }

    public function ensureSpace(float $height): void
    {
        if (($this->y - $height) < self::MARGIN) {
            $this->addPage();
        }
    }

    public function text(
        string $text,
        float $size = 10.0,
        bool $bold = false,
        array $rgb = [0.0, 0.0, 0.0],
        float $indent = 0.0,
        ?float $lineHeight = null,
        bool $wrap = false,
        float $gapAfter = 0.0
    ): void {
        $lineHeight ??= $size * 1.45;
        $maxChars = max(10, (int) floor((self::PAGE_WIDTH - (2 * self::MARGIN) - $indent) / max(1.0, $size * 0.5)));

        $lines = $wrap ? explode("\n", wordwrap($text, $maxChars, "\n", true)) : [$text];

        foreach ($lines as $line) {
            $this->ensureSpace($lineHeight);
            $this->y -= $lineHeight;
            $this->appendContent($this->textCommand($line, self::MARGIN + $indent, $this->y, $size, $bold, $rgb));
        }

        $this->y -= $gapAfter;
    }

    public function heading(string $text): void
    {
        $this->text($text, 16.0, true, [0.01, 0.36, 0.19], 0.0, 24.0, false, 4.0);
    }

    public function sectionTitle(string $text): void
    {
        $this->ensureSpace(22.0);
        $this->text($text, 11.5, true, [0.01, 0.36, 0.19], 0.0, 20.0, false, 2.0);
    }

    public function horizontalLine(array $rgb = [0.83, 0.83, 0.83], float $width = 0.7): void
    {
        $this->ensureSpace(8.0);
        $this->y -= 4.0;
        $this->appendContent(sprintf(
            "%.2F w\n%.2F %.2F %.2F RG\n%.2F %.2F m %.2F %.2F l S\n",
            $width,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            self::MARGIN,
            $this->y,
            self::PAGE_WIDTH - self::MARGIN,
            $this->y
        ));
        $this->y -= 6.0;
    }

    /**
     * @param array<int, string> $headers
     * @param array<int, array<int, string>> $rows
     * @param array<int, float> $widths
     */
    public function table(array $headers, array $rows, array $widths, float $fontSize = 8.0): void
    {
        $rowHeight = 16.0;

        $drawRow = function (array $cells, bool $header = false) use ($widths, $fontSize, $rowHeight) {
            $this->ensureSpace($rowHeight);
            $top = $this->y;

            if ($header) {
                $this->appendContent(sprintf(
                    "0.94 0.96 0.91 rg\n%.2F %.2F %.2F %.2F re f\n",
                    self::MARGIN,
                    $top - $rowHeight,
                    array_sum($widths),
                    $rowHeight
                ));
            }

            $x = self::MARGIN;
            foreach ($widths as $index => $width) {
                $cell = (string) ($cells[$index] ?? '');
                $maxChars = max(3, (int) floor(($width - 6) / max(1.0, $fontSize * 0.52)));
                if (strlen($cell) > $maxChars) {
                    $cell = substr($cell, 0, max(1, $maxChars - 1)) . '…';
                }

                $this->appendContent($this->textCommand($cell, $x + 3.0, $top - 11.5, $fontSize, $header, [0.05, 0.05, 0.05]));
                $x += $width;
            }

            $this->appendContent(sprintf(
                "0.75 w\n0.82 0.82 0.82 RG\n%.2F %.2F m %.2F %.2F l S\n",
                self::MARGIN,
                $top - $rowHeight,
                self::MARGIN + array_sum($widths),
                $top - $rowHeight
            ));

            $this->y = $top - $rowHeight;
        };

        $drawRow($headers, true);

        foreach ($rows as $row) {
            $drawRow($row);
        }
    }

    public function build(): string
    {
        $pageCount = count($this->pages);
        $fontRegular = 3 + (2 * $pageCount);
        $fontBold = $fontRegular + 1;

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';

        $kids = [];
        for ($i = 0; $i < $pageCount; $i++) {
            $pageObj = 3 + (2 * $i);
            $contentObj = 4 + (2 * $i);
            $kids[] = $pageObj . ' 0 R';

            $objects[$pageObj] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.0F %.0F] /Resources << /Font << /F1 %d 0 R /F2 %d 0 R >> >> /Contents %d 0 R >>',
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $fontRegular,
                $fontBold,
                $contentObj
            );

            $content = $this->pages[$i];
            $objects[$contentObj] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
        }

        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $pageCount . ' >>';
        $objects[$fontRegular] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[$fontBold] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= "{$number} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $size = count($objects) + 1;

        $pdf .= "xref\n0 {$size}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $size; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }

        $pdf .= "trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    private function appendContent(string $content): void
    {
        $this->pages[$this->currentPage] .= $content;
    }

    private function textCommand(string $text, float $x, float $y, float $size, bool $bold, array $rgb): string
    {
        $font = $bold ? '/F2' : '/F1';
        $escaped = $this->escape($text);

        return sprintf(
            "BT\n%s %.2F Tf\n%.3F %.3F %.3F rg\n1 0 0 1 %.2F %.2F Tm\n(%s) Tj\nET\n",
            $font,
            $size,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $y,
            $escaped
        );
    }

    private function escape(string $text): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted === false) {
            $converted = $text;
        }

        $converted = preg_replace('/[\r\n\t]+/', ' ', $converted) ?? $converted;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $converted);
    }
}
