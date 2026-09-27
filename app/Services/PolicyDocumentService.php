<?php

namespace App\Services;

use App\Models\InsuranceCompany;
use App\Models\Policy;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * Renders an insurance policy as a styled RTL PDF with the Cairo typeface and
 * stores it on the public disk, so clients can download or embed it.
 *
 * Mirrors the design system of the admin dashboard (brand #465fff).
 */
class PolicyDocumentService
{
    /** Disk the generated documents live on (storage/app/public). */
    public const DISK = 'public';

    /** Directory inside the disk. */
    public const DIRECTORY = 'policies';

    private const FONT_DIR = 'fonts';

    /**
     * Returns the stored relative path, generating the file when needed.
     */
    public function ensure(Policy $policy, bool $force = false): string
    {
        if (! $force && $policy->pdf_path && Storage::disk(self::DISK)->exists($policy->pdf_path)) {
            return $policy->pdf_path;
        }

        return $this->generate($policy);
    }

    /**
     * Renders the PDF, stores it and records the path on the policy.
     */
    public function generate(Policy $policy): string
    {
        $path = $this->pathFor($policy);

        Storage::disk(self::DISK)->put($path, $this->binary($policy));

        $policy->forceFill(['pdf_path' => $path])->save();

        return $path;
    }

    /**
     * The raw PDF bytes, without touching storage.
     */
    public function binary(Policy $policy): string
    {
        $mpdf = $this->makePdf();

        $mpdf->SetTitle('وثيقة تأمين — '.$policy->policy_number);

        $mpdf->WriteHTML($this->renderHtml($policy));

        return $mpdf->Output('', 'S');
    }

    /**
     * Download (or inline-preview) the document. Generates it on first access.
     */
    public function response(Policy $policy, bool $inline = false, bool $force = false)
    {
        $path = $this->ensure($policy, $force);
        $absolute = Storage::disk(self::DISK)->path($path);
        $fileName = 'policy-'.$policy->serial_number.'.pdf';

        return $inline
            ? response()->file($absolute, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$fileName.'"',
            ])
            : response()->download($absolute, $fileName, ['Content-Type' => 'application/pdf']);
    }

    private function pathFor(Policy $policy): string
    {
        $serial = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $policy->serial_number) ?: (string) $policy->id;

        return self::DIRECTORY.'/'.'policy-'.$serial.'.pdf';
    }

    private function renderHtml(Policy $policy): string
    {
        $policy->loadMissing(['company', 'product', 'plan', 'vehicle', 'owner', 'invoice', 'insuranceRequest']);

        $company = $policy->company;

        $vehicle = $policy->vehicle;
        $status  = $policy->computedStatus();

        $statusMap = [
            'active'    => ['text' => 'سارية',    'color' => '#027a48'],
            'expired'   => ['text' => 'منتهية',   'color' => '#b54708'],
            'cancelled' => ['text' => 'ملغاة',    'color' => '#b42318'],
            'pending'   => ['text' => 'معلقة',    'color' => '#344054'],
        ];

        $html = View::make('pdf.policy', [
            'policy'        => $policy,
            'company'       => $company,
            'vehicle'       => $vehicle,
            'owner'         => $policy->owner,
            'plan'          => $policy->plan,
            'product'       => $policy->product,
            'snapshot'      => $policy->policy_data_snapshot ?? [],
            'logo'          => $this->resolveLogo($company),
            'qrUrl'         => $this->verificationUrl($policy),
            'status'        => $status,
            'generatedAt'   => now(),
            'vehicleName'   => trim(($vehicle->make ?? '') . ' ' . ($vehicle->model ?? '')) ?: '—',
            'companyName'   => $company?->name ?? config('app.name'),
            'requestNumber' => $policy->insuranceRequest?->request_number ?? $policy->policy_number,
            'statusText'    => $statusMap[$status]['text'] ?? $status,
            'statusColor'   => $statusMap[$status]['color'] ?? '#344054',
            'payMap'        => [
                'paid'    => 'مدفوع',
                'unpaid'  => 'غير مدفوع',
                'partial' => 'مدفوع جزئياً',
                'refunded'=> 'مسترجع',
            ],
            'money' => fn ($amount) => number_format((float) $amount, 2) . ' د.ل',
            'date'  => fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('Y/m/d') : '—',
        ])->render();

        return $html;
    }

    /**
     * Company logo when uploaded, otherwise the platform logo bundled with the app.
     * Returned as a data URI so mpdf never has to resolve a URL.
     */
    private function resolveLogo(?InsuranceCompany $company): ?string
    {
        $candidates = [];

        if ($company?->logo_path) {
            $candidates[] = Storage::disk(self::DISK)->path($company->logo_path);
        }

        $candidates[] = public_path('logo.png');

        foreach ($candidates as $file) {
            if ($file && is_file($file)) {
                $mime = $this->mimeFor($file);

                return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($file));
            }
        }

        return null;
    }

    private function mimeFor(string $file): string
    {
        return match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };
    }

    private function verificationUrl(Policy $policy): string
    {
        return rtrim((string) config('app.url'), '/').'/api/v1/verify/'.$policy->serial_number;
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

            // Full-bleed artwork; spacing lives inside the template.
            'margin_top' => 0,
            'margin_bottom' => 0,
            'margin_left' => 0,
            'margin_right' => 0,

            'tempDir' => $tempDir,

            'fontDir' => array_merge($fontDirs, [public_path(self::FONT_DIR)]),
            'fontdata' => $fontData + [
                'cairo' => [
                    'R' => 'Cairo-Regular.ttf',
                    'B' => 'Cairo-Bold.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
                'cairosemibold' => [
                    'R' => 'Cairo-SemiBold.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
                'cairoblack' => [
                    'R' => 'Cairo-ExtraBold.ttf',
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
