<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\SvgWriter;

/** QR codes as inline SVG data URIs (no binary storage, prints cleanly). */
class QrService
{
    public static function svgDataUri(string $text, int $size = 220): string
    {
        $result = (new Builder(
            writer: new SvgWriter(),
            data: $text,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: $size,
            margin: 8,
        ))->build();

        return 'data:image/svg+xml;base64,'.base64_encode($result->getString());
    }

    public static function studentPayload(\App\Models\Student $student): string
    {
        return 'SCHOOLOS:STUDENT:'.$student->student_id.'|'.$student->admission_no.'|'.$student->fullName();
    }
}
