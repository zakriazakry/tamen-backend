<?php

namespace App\Services;

use App\Models\RechargeCardBatch;
use Illuminate\Support\Facades\View;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * Renders a recharge-card batch as a professional RTL issuance document.
 *
 * This is an issuance record (batch number, denomination, quantity, issuer),
 * not a financial sale. The optional code sheet is only included when the
 * caller explicitly asks for it.
 */
class RechargeBatchDocumentService
{
    private const FONT_DIR = 'fonts';

    /**
     * @param  array<int, string>  $codes
     */
    public function binary(RechargeCardBatch $batch, array $codes = []): string
    {
        $batch->loadMissing('creator');

        $mpdf = $this->makePdf();
        $mpdf->SetTitle('إصدار كروت تعبئة — '.$batch->batch_number);
        $mpdf->SetHTMLFooter($this->footer($mpdf));

        $mpdf->WriteHTML(View::make('pdf.recharge-batch', [
            'batch' => $batch,
            'codes' => $codes,
            'logo' => $this->logo(),
            'currency' => config('wallet.currency', 'LYD'),
            'amountLabel' => app(RechargeCardService::class)->amountLabel((string) $batch->amount),
            'totalValue' => number_format((float) $batch->amount * (int) $batch->quantity, 3, '.', ''),
            'generatedAt' => now(),
        ])->render());

        return $mpdf->Output('', 'S');
    }

    private function footer(Mpdf $mpdf): string
    {
        return '<div style="text-align:center;font-family:cairo;font-size:9px;color:#64748b;">'
            .'صفحة {PAGENO} من {nbpg}'
            .'</div>';
    }

    private function logo(): ?string
    {
        foreach ([public_path('logo.png'), public_path('logo.svg')] as $file) {
            if (is_file($file)) {
                $mime = str_ends_with($file, '.svg') ? 'image/svg+xml' : 'image/png';

                return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($file));
            }
        }

        return null;
    }

    private function makePdf(): Mpdf
    {
        $defaultConfig = (new ConfigVariables)->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new FontVariables)->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_top' => 16,
            'margin_bottom' => 16,
            'margin_left' => 14,
            'margin_right' => 14,
            'tempDir' => $tempDir,
            'fontDir' => array_merge($fontDirs, [public_path(self::FONT_DIR)]),
            'fontdata' => $fontData + [
                'cairo' => [
                    'R' => 'Cairo-Regular.ttf',
                    'B' => 'Cairo-Bold.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
            ],
            'default_font' => 'cairo',
            'autoScriptToLang' => true,
            'autoLangToFont' => false,
            'autoArabic' => true,
            'directionality' => 'rtl',
        ]);

        $mpdf->SetDirectionality('rtl');
        $mpdf->autoArabic = true;
        $mpdf->allow_charset_conversion = true;
        $mpdf->SetCreator(config('app.name'));

        return $mpdf;
    }
}
