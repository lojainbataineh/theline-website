<?php

namespace App\Shop;

use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode as Generator;
use chillerlan\QRCode\QROptions;

/**
 * SVG QR codes for the table and street sales-unit links.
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
}
