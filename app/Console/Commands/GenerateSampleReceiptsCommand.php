<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class GenerateSampleReceiptsCommand extends Command
{
    protected $signature = 'receipts:generate-samples';

    protected $description = 'Generate realistic thermal receipt sample PNG images in public/samples/';

    public function handle(): int
    {
        if (! extension_loaded('gd')) {
            $this->error('PHP GD extension is required to generate sample receipt images.');

            return self::FAILURE;
        }

        $outputDir = public_path('samples');
        File::ensureDirectoryExists($outputDir);

        $samples = [
            [
                'filename' => 'receipt-coffee.png',
                'merchant' => 'BLUE BOTTLE COFFEE',
                'tagline' => '66 Mint Street, San Francisco, CA 94103',
                'phone' => '(510) 653-3394  |  Store #014',
                'date' => 'Date: 2026-12-18   Time: 09:42 AM',
                'receipt_no' => 'Order #BB-84920   Server: Maya L.',
                'items' => [
                    ['2x Gibraltar Espresso', '$10.50'],
                    ['   @ $5.25 each', ''],
                    ['1x Oat Milk Matcha Latte', '$6.50'],
                    ['1x Almond Croissant', '$6.50'],
                ],
                'subtotal' => '$23.50',
                'tax_label' => 'CA Sales Tax (8.75%)',
                'tax' => '$2.06',
                'total' => '$25.56',
                'payment' => 'VISA **** 4821  (Contactless)',
                'footer' => 'Thank you for brewing with us!',
            ],
            [
                'filename' => 'receipt-grocery.png',
                'merchant' => 'WHOLE FOODS MARKET',
                'tagline' => '525 N Lamar Blvd, Austin, TX 78703',
                'phone' => '(512) 476-1206  |  Lane #07',
                'date' => 'Date: 2026-12-21   Time: 05:18 PM',
                'receipt_no' => 'Trans #WF-392014   Prime Member',
                'items' => [
                    ['1x Organic Honeycrisp Apples 3lb', '$8.99'],
                    ['2x Wild Alaskan Salmon Fillets', '$33.00'],
                    ['   @ $16.50 each', ''],
                    ['1x Artisan Sourdough Loaf', '$6.49'],
                    ['2x Cold Brew Coffee Concentrate', '$21.98'],
                    ['   @ $10.99 each', ''],
                    ['1x Organic Baby Spinach & Avocados', '$13.69'],
                ],
                'subtotal' => '$84.15',
                'tax_label' => 'TX Tax (5.00%)',
                'tax' => '$4.21',
                'total' => '$88.36',
                'payment' => 'AMEX **** 1009  (Chip)',
                'footer' => 'Fresh & Organic. See you soon!',
            ],
            [
                'filename' => 'receipt-hardware.png',
                'merchant' => 'APPLE STORE FIFTH AVENUE',
                'tagline' => '767 Fifth Avenue, New York, NY 10153',
                'phone' => '(212) 336-1440  |  Register #12',
                'date' => 'Date: 2026-12-24   Time: 02:15 PM',
                'receipt_no' => 'Receipt #R412-990482   USD',
                'items' => [
                    ['1x Magic Trackpad (USB-C)', '$129.00'],
                    ['1x 96W USB-C Power Adapter', '$79.00'],
                    ['1x USB-C Woven Charge Cable 2m', '$20.00'],
                ],
                'subtotal' => '$228.00',
                'tax_label' => 'NYC Sales Tax (8.875%)',
                'tax' => '$20.24',
                'total' => '$248.24',
                'payment' => 'APPLE PAY (MC **** 7742)',
                'footer' => '14-Day Return Policy · apple.com',
            ],
        ];

        foreach ($samples as $sample) {
            $path = $outputDir.DIRECTORY_SEPARATOR.$sample['filename'];
            $this->renderReceiptImage($sample, $path);
            $this->info("Generated {$sample['filename']}");
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function renderReceiptImage(array $data, string $outputPath): void
    {
        $width = 620;
        $lineCount = count($data['items']);
        $height = 560 + ($lineCount * 30);

        $img = imagecreatetruecolor($width, $height);

        // Colors
        $bgOuter = imagecolorallocate($img, 241, 245, 249);
        $paper = imagecolorallocate($img, 255, 255, 252);
        $shadow = imagecolorallocate($img, 226, 232, 240);
        $ink = imagecolorallocate($img, 23, 23, 28);
        $muted = imagecolorallocate($img, 100, 116, 139);
        $divider = imagecolorallocate($img, 180, 190, 205);

        imagefill($img, 0, 0, $bgOuter);

        // Receipt paper drop shadow & card
        $marginX = 36;
        $marginY = 24;
        $paperW = $width - ($marginX * 2);
        $paperH = $height - ($marginY * 2);

        imagefilledrectangle($img, $marginX + 6, $marginY + 6, $marginX + $paperW + 6, $marginY + $paperH + 6, $shadow);
        imagefilledrectangle($img, $marginX, $marginY, $marginX + $paperW, $marginY + $paperH, $paper);

        // Subtle serrated top & bottom triangles
        for ($x = $marginX; $x < $marginX + $paperW; $x += 16) {
            imagefilledpolygon($img, [$x, $marginY, $x + 8, $marginY + 8, $x + 16, $marginY], $bgOuter);
            imagefilledpolygon($img, [$x, $marginY + $paperH, $x + 8, $marginY + $paperH - 8, $x + 16, $marginY + $paperH], $bgOuter);
        }

        $fontPath = $this->resolveMonospaceFont();
        $y = $marginY + 52;
        $leftX = $marginX + 34;
        $rightX = $marginX + $paperW - 34;

        // Merchant Header
        $this->drawCenteredText($img, $data['merchant'], $width, $y, 18, $ink, $fontPath, true);
        $y += 28;
        $this->drawCenteredText($img, $data['tagline'], $width, $y, 11, $muted, $fontPath);
        $y += 22;
        $this->drawCenteredText($img, $data['phone'], $width, $y, 10, $muted, $fontPath);
        $y += 24;

        $this->drawDashedLine($img, $leftX, $rightX, $y, $divider);
        $y += 26;

        // Meta
        $this->drawLeftText($img, $data['date'], $leftX, $y, 11, $ink, $fontPath);
        $y += 22;
        $this->drawLeftText($img, $data['receipt_no'], $leftX, $y, 11, $muted, $fontPath);
        $y += 22;

        $this->drawDashedLine($img, $leftX, $rightX, $y, $divider);
        $y += 28;

        // Column header
        $this->drawLeftText($img, 'DESCRIPTION', $leftX, $y, 10, $muted, $fontPath);
        $this->drawRightText($img, 'AMOUNT', $rightX, $y, 10, $muted, $fontPath);
        $y += 26;

        // Items
        foreach ($data['items'] as [$label, $price]) {
            $isSubline = str_starts_with($label, '   ');
            $this->drawLeftText($img, $label, $leftX, $y, $isSubline ? 10 : 12, $isSubline ? $muted : $ink, $fontPath);
            if ($price !== '') {
                $this->drawRightText($img, $price, $rightX, $y, 12, $ink, $fontPath);
            }
            $y += 28;
        }

        $y += 6;
        $this->drawDashedLine($img, $leftX, $rightX, $y, $divider);
        $y += 30;

        // Totals
        $this->drawLeftText($img, 'Subtotal', $leftX, $y, 12, $ink, $fontPath);
        $this->drawRightText($img, $data['subtotal'], $rightX, $y, 12, $ink, $fontPath);
        $y += 26;

        $this->drawLeftText($img, $data['tax_label'], $leftX, $y, 12, $muted, $fontPath);
        $this->drawRightText($img, $data['tax'], $rightX, $y, 12, $muted, $fontPath);
        $y += 34;

        $this->drawLeftText($img, 'TOTAL (USD)', $leftX, $y, 15, $ink, $fontPath, true);
        $this->drawRightText($img, $data['total'], $rightX, $y, 15, $ink, $fontPath, true);
        $y += 26;

        $this->drawDashedLine($img, $leftX, $rightX, $y, $divider);
        $y += 28;

        $this->drawLeftText($img, 'PAID: '.$data['payment'], $leftX, $y, 10, $muted, $fontPath);
        $y += 34;

        // Decorative barcode
        $barcodeStart = $marginX + 120;
        $barcodeEnd = $marginX + $paperW - 120;
        $seed = crc32($data['filename']);
        for ($bx = $barcodeStart; $bx < $barcodeEnd; $bx += 4) {
            $barW = (($seed + $bx) % 3 === 0) ? 2 : 1;
            if ((($seed >> (($bx / 4) % 16)) & 1) === 1 || $bx % 12 === 0) {
                imagefilledrectangle($img, $bx, $y, $bx + $barW, $y + 38, $ink);
            }
        }
        $y += 58;

        $this->drawCenteredText($img, $data['footer'], $width, $y, 11, $muted, $fontPath);

        imagepng($img, $outputPath, 6);
        imagedestroy($img);
    }

    private function resolveMonospaceFont(): ?string
    {
        $candidates = [
            'C:\\Windows\\Fonts\\consola.ttf',
            'C:\\Windows\\Fonts\\cour.ttf',
            'C:\\Windows\\Fonts\\arial.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSansMono.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationMono-Regular.ttf',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function drawDashedLine(\GdImage $img, int $x1, int $x2, int $y, int $color): void
    {
        for ($x = $x1; $x < $x2; $x += 10) {
            imageline($img, $x, $y, min($x + 5, $x2), $y, $color);
        }
    }

    private function drawLeftText(\GdImage $img, string $text, int $x, int $y, int $size, int $color, ?string $font, bool $bold = false): void
    {
        if ($font && function_exists('imagettftext')) {
            imagettftext($img, $size, 0, $x, $y, $color, $font, $text);
            if ($bold) {
                imagettftext($img, $size, 0, $x + 1, $y, $color, $font, $text);
            }

            return;
        }

        imagestring($img, $bold ? 5 : 4, $x, $y - 14, $text, $color);
    }

    private function drawRightText(\GdImage $img, string $text, int $rightX, int $y, int $size, int $color, ?string $font, bool $bold = false): void
    {
        if ($font && function_exists('imagettftext')) {
            $box = imagettfbbox($size, 0, $font, $text);
            $textW = abs($box[2] - $box[0]);
            $x = $rightX - $textW;
            imagettftext($img, $size, 0, $x, $y, $color, $font, $text);
            if ($bold) {
                imagettftext($img, $size, 0, $x + 1, $y, $color, $font, $text);
            }

            return;
        }

        $gdFont = $bold ? 5 : 4;
        $textW = strlen($text) * imagefontwidth($gdFont);
        imagestring($img, $gdFont, $rightX - $textW, $y - 14, $text, $color);
    }

    private function drawCenteredText(\GdImage $img, string $text, int $canvasW, int $y, int $size, int $color, ?string $font, bool $bold = false): void
    {
        if ($font && function_exists('imagettftext')) {
            $box = imagettfbbox($size, 0, $font, $text);
            $textW = abs($box[2] - $box[0]);
            $x = (int) (($canvasW - $textW) / 2);
            imagettftext($img, $size, 0, $x, $y, $color, $font, $text);
            if ($bold) {
                imagettftext($img, $size, 0, $x + 1, $y, $color, $font, $text);
            }

            return;
        }

        $gdFont = $bold ? 5 : 4;
        $textW = strlen($text) * imagefontwidth($gdFont);
        imagestring($img, $gdFont, (int) (($canvasW - $textW) / 2), $y - 14, $text, $color);
    }
}
