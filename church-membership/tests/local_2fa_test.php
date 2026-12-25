<?php
declare(strict_types=1);
// Optional argument supports validation against a matching installed dependency tree.
$autoload = $argv[1] ?? __DIR__ . '/../vendor/autoload.php';
if (!is_file($autoload)) throw new RuntimeException('Install locked Composer dependencies first.');
require $autoload;
require __DIR__ . '/../includes/LocalQRCodeProvider.php';
// Make any PHP stream HTTP attempt fail; run with curl execution disabled as well.
foreach (['http', 'https', 'ftp'] as $scheme) {
    if (in_array($scheme, stream_get_wrappers(), true)) stream_wrapper_unregister($scheme);
}
function check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
$provider = new LocalQRCodeProvider();
$tfa = new \RobThree\Auth\TwoFactorAuth($provider, 'Demo Community');
$secret = $tfa->createSecret();
$uri = $tfa->getQRCodeImageAsDataUri('demo-local-user', $secret, 200);
check(str_starts_with($uri, 'data:image/svg+xml;base64,'), 'Enrollment QR must be a local SVG data URI.');
$svg = base64_decode(substr($uri, strpos($uri, ',') + 1), true);
check(is_string($svg) && str_contains($svg, '<svg') && str_contains($svg, '<path'), 'QR must contain rendered modules.');
check(!preg_match('/(?:href|src)=[\'"]https?:/i', $svg), 'QR must not load remote resources.');
$time = 1700000000;
$code = $tfa->getCode($secret, $time);
check($tfa->verifyCode($secret, $code, 0, $time), 'Locally generated TOTP must verify.');
$wrong = str_pad((string)(((int)$code + 1) % 1000000), 6, '0', STR_PAD_LEFT);
check(!$tfa->verifyCode($secret, $wrong, 0, $time), 'Incorrect TOTP must be rejected.');
check(!$tfa->verifyCode($secret, $code, 0, $time + 300), 'Expired TOTP must be rejected.');
foreach (['2fa_setup.php', '2fa_verify.php'] as $page) {
    $source = file_get_contents(__DIR__ . '/../' . $page);
    check(str_contains($source, 'new LocalQRCodeProvider()'), 'Both routes must select the local provider.');
    check(!str_contains($source, 'QRServerProvider') && !str_contains($source, 'GoogleChartsQrCodeProvider'), 'External providers must be absent.');
}
echo "PASS: local SVG enrollment and valid/invalid/expired TOTP; both routes select local QR.\n";
