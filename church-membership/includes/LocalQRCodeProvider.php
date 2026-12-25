<?php
declare(strict_types=1);

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Output\QRMarkupSVG;
use RobThree\Auth\Providers\Qr\IQRCodeProvider;

/** Encodes enrollment secrets locally; never sends OTP payloads to a QR service. */
final class LocalQRCodeProvider implements IQRCodeProvider
{
    public function getQRCodeImage(string $qrText, int $size): string
    {
        if ($size <= 0) throw new InvalidArgumentException('QR size must be positive.');
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'svgUseFillAttributes' => true,
            'addQuietzone' => true,
        ]);
        return (new QRCode($options))->render($qrText);
    }

    public function getMimeType(): string
    {
        return 'image/svg+xml';
    }
}
