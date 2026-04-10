<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Filters;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Color\Gray;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use Keepsuit\Liquid\Filters\FiltersProvider;

class QrCodeFilters extends FiltersProvider
{
    public function qr_code(mixed $data, mixed $size = 11, mixed $level = '', mixed $view = 'responsive'): string
    {
        $payload = (string) $data;

        if ($payload === '') {
            return '';
        }

        $modulePixels = max(1, (int) $size);
        $levelStr = Str::lower((string) $level);

        $ecLevel = match ($levelStr) {
            'l' => ErrorCorrectionLevel::L(),
            'm' => ErrorCorrectionLevel::M(),
            'q' => ErrorCorrectionLevel::Q(),
            'h' => ErrorCorrectionLevel::H(),
            default => ErrorCorrectionLevel::H(),
        };

        $qrCode = Encoder::encode($payload, $ecLevel, Encoder::DEFAULT_BYTE_MODE_ENCODING);
        $matrixSize = $qrCode->getMatrix()->getWidth();
        $totalPixels = $matrixSize * $modulePixels;

        $fill = Fill::uniformColor(new Gray(100), new Gray(0));
        $style = new RendererStyle($totalPixels, 0, null, null, $fill);
        $renderer = new ImageRenderer($style, new SvgImageBackEnd);
        $writer = new Writer($renderer);

        $svg = $writer->writeString($payload, Encoder::DEFAULT_BYTE_MODE_ENCODING, $ecLevel);

        $viewStr = is_string($view) ? Str::lower($view) : 'responsive';
        $responsive = $viewStr !== 'fixed';

        return $this->decorateSvg($svg, $responsive);
    }

    private function decorateSvg(string $svg, bool $responsive): string
    {
        if ($responsive) {
            $svg = preg_replace('/\swidth="[0-9.]+"/', '', $svg, 1) ?? $svg;
            $svg = preg_replace('/\sheight="[0-9.]+"/', '', $svg, 1) ?? $svg;
        } else {
            $svg = preg_replace('/\sviewBox="[^"]*"/', '', $svg, 1) ?? $svg;
        }

        $svg = preg_replace(
            '/<svg\s+xmlns="http:\/\/www\.w3\.org\/2000\/svg"/',
            '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:ev="http://www.w3.org/2001/xml-events"',
            $svg,
            1
        ) ?? $svg;

        return preg_replace(
            '/version="1\.1"/',
            'version="1.1" shape-rendering="crispEdges" class="qr-code"',
            $svg,
            1
        ) ?? $svg;
    }
}
