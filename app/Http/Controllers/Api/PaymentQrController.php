<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentOrder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Response;

class PaymentQrController extends Controller
{
    public function __invoke(PaymentOrder $paymentOrder): Response
    {
        abort_unless($paymentOrder->khqr_text, 404, 'KHQR text is not available.');

        $qrCode = QrCode::create($paymentOrder->khqr_text)
            ->setEncoding(new Encoding('UTF-8'))
            ->setErrorCorrectionLevel(ErrorCorrectionLevel::Medium)
            ->setSize(360)
            ->setMargin(12)
            ->setRoundBlockSizeMode(RoundBlockSizeMode::Margin);
        $result = (new PngWriter)->write($qrCode);

        return response($result->getString(), 200, [
            'Content-Type' => $result->getMimeType(),
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
