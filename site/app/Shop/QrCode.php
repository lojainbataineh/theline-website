<?php

namespace App\Shop;

use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode as Generator;
use chillerlan\QRCode\QROptions;

/**
 * QR codes for the table and street sales-unit links: SVG for the web admin, rows of modules for the dashboard app,
 * which draws them itself (no image library needed on the server).
 */
final class QrCode
{
    public static function svg(string $data, bool $xmlHeader = false): string
    {
        $options = new QROptions;
        $options->outputInterface = QRMarkupSVG::class;
        $options->outputBase64 = false;
        $options->svgAddXmlHeader = $xmlHeader;
        $options->addQuietzone = true;
        $options->quietzoneSize = 2;

        return (new Generator($options))->render($data);
    }

    /**
     * The code's dark modules, one string of 0/1 per row, quiet zone included.
     *
     * @return list<string>
     */
    public static function rows(string $data): array
    {
        $options = new QROptions;
        $options->addQuietzone = true;
        $options->quietzoneSize = 2;

        $matrix = (new Generator($options))->addByteSegment($data)->getQRMatrix()->getMatrix(true);

        return array_map(fn (array $row): string => implode('', array_map(fn (bool $dark): string => $dark ? '1' : '0', $row)), $matrix);
    }
}
