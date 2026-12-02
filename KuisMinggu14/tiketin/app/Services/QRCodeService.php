<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * QR Code berbasis SVG (tidak membutuhkan ekstensi GD), dipakai di halaman
 * "Tiket Saya" (data URI) dan di PDF e-ticket (Dompdf merender SVG sebagai vektor).
 */
class QRCodeService
{
    public function dataUri(string $content): string
    {
        $options = new QROptions([
            'outputInterface'  => QRMarkupSVG::class,
            'outputBase64'     => true,
            'svgAddXmlHeader'  => true,
            'eccLevel'         => EccLevel::M,
            'drawLightModules' => false,
            'connectPaths'     => true,
            'addQuietzone'     => true,
            'quietzoneSize'    => 2,
        ]);

        return (new QRCode($options))->render($content);
    }
}
