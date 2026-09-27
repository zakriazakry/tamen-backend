        <!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />

    <style>
        @page {
            margin-top: 0;
            margin-right: 0;
            margin-bottom: 30mm;
            margin-left: 0;
            footer: html_pageFooter;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'cairo', 'DejaVu Sans', sans-serif;
            direction: rtl;
            unicode-bidi: embed;
            color: #101828;
            font-size: 10.5px;
            line-height: 1.9;
        }

        .ltr {
            direction: ltr;
            unicode-bidi: embed;
        }

        .strong {
            font-family: 'cairosemibold', 'cairo', sans-serif;
        }

        .bold {
            font-family: 'cairoblack', 'cairo', sans-serif;
        }

        /* ---------- brand header ---------- */
        .header-band {
            background-color: #153e75;
            padding: 8mm 10mm;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .doc-title {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 24px;
            color: #ffffff;
            line-height: 1.05;
        }

        .doc-sub {
            font-family: 'cairosemibold', 'cairo', sans-serif;
            font-size: 9px;
            color: #c7d2fe;
        }

        .brand-name {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 16px;
            color: #ffffff;
            line-height: 1.3;
        }

        .brand-meta {
            font-size: 8.6px;
            color: #c7d2fe;
            line-height: 1.7;
        }

        .logo-holder {
            background-color: #ffffff;
            padding: 1.6mm;
        }

        /* ---------- page ---------- */
        .page {
            padding: 0 10mm;
        }

        /* ---------- hero ---------- */
        .doc-hero {
            width: 100%;
            border-collapse: collapse;
            margin: 7mm 0 8mm;
        }

        .doc-hero td {
            border: 1px solid #d0d5dd;
            background-color: #f8fafc;
            padding: 5mm 5.5mm;
            vertical-align: middle;
        }

        .hero-label {
            font-size: 8.5px;
            color: #667085;
        }

        .hero-number {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 18px;
            color: #153e75;
            line-height: 1.3;
        }

        .hero-serial {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 14px;
            color: #153e75;
            letter-spacing: 1px;
        }

        .qr-caption {
            font-size: 7.4px;
            color: #667085;
        }

        .status-text {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 13px;
            color: #ffffff;
            text-align: center;
        }

        /* ---------- sections ---------- */
        .section {
            margin-bottom: 7mm;
        }

        .section-title {
            font-size: 12px;
            color: #153e75;
            border-right: 4px solid #153e75;
            padding-right: 3mm;
            margin-bottom: 3.6mm;
            line-height: 1.5;
        }

        .section-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #d0d5dd;
        }

        .section-table td {
            padding: 3.6mm 4mm;
            border: 1px solid #e4e7ec;
            font-size: 10px;
            vertical-align: top;
            line-height: 1.8;
        }

        .section-table .label {
            background-color: #f8fafc;
            color: #475467;
            width: 20%;
        }

        .section-table .label.split {
            width: 20%;
        }

        .section-table .value {
            color: #101828;
            font-family: 'cairosemibold', 'cairo', sans-serif;
            width: 30%;
        }

        /* ---------- money / validity ---------- */
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }

        .financial-box {
            border: 1px solid #d0d5dd;
        }

        .validity-box {
            border: 1px solid #d0d5dd;
        }

        .box-head {
            background-color: #153e75;
            color: #ffffff;
            padding: 3.4mm 4mm;
            font-size: 10.5px;
        }

        .box-row td {
            padding: 3.2mm 4mm;
            border-bottom: 1px solid #e4e7ec;
            font-size: 9.6px;
        }

        .box-label {
            color: #475467;
            width: 46%;
        }

        .box-value {
            color: #101828;
            font-family: 'cairosemibold', 'cairo', sans-serif;
            text-align: left;
        }

        .total-row td {
            background-color: #ecf3ff;
            color: #153e75;
            font-family: 'cairoblack', 'cairo', sans-serif;
            padding: 3.8mm 4mm;
            border-top: 2px solid #153e75;
            font-size: 12px;
        }

        /* ---------- coverage note ---------- */
        .coverage-note {
            border: 1px solid #d0d5dd;
            border-right: 4px solid #153e75;
            background-color: #fcfcfd;
            padding: 4.6mm 5mm;
            margin-top: 2mm;
        }

        .coverage-note-title {
            font-size: 11px;
            color: #153e75;
            margin-bottom: 2.2mm;
        }

        .coverage-note-body {
            font-size: 9.4px;
            color: #475467;
            line-height: 2;
        }

        /* ---------- legal + verification ---------- */
        .legal-box {
            border: 1px solid #d0d5dd;
            padding: 4.6mm 5mm;
            margin-top: 6mm;
        }

        .legal-title {
            font-size: 11px;
            color: #153e75;
            margin-bottom: 2.6mm;
        }

        .legal-text {
            font-size: 9px;
            color: #475467;
        }

        .legal-item {
            margin-bottom: 2.4mm;
            line-height: 1.95;
        }

        .verification-box {
            border: 1px solid #d0d5dd;
            background-color: #f8fafc;
            padding: 4.6mm 5mm;
            margin-top: 6mm;
        }

        .verify-title {
            font-size: 11px;
            color: #153e75;
            margin-bottom: 2.6mm;
        }

        .verify-text {
            font-size: 9px;
            color: #475467;
            line-height: 2;
        }

        /* ---------- signatures ---------- */
        .sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16mm;
        }

        .sign-table td {
            width: 33.33%;
            text-align: center;
            font-size: 8.6px;
            color: #667085;
            padding-top: 2mm;
        }

        .sign-space {
            height: 6mm;
        }

        .sign-line {
            width: 46mm;
            border-top: 1px solid #98a2b3;
            margin: 0 auto;
            padding-top: 2.2mm;
        }

        /* ---------- footer ---------- */
        .footer-note {
            font-size: 8px;
            color: #667085;
        }

        .footer-code {
            font-size: 8px;
            color: #153e75;
            font-family: 'cairosemibold', 'cairo', sans-serif;
            text-align: left;
        }
    </style>
</head>

<body>
    @php $companyName = $company->name_ar ?? config('app.name'); @endphp

    @php
        $statusMap = [
            'active' => ['سارية', '#12b76a'],
            'expiring_soon' => ['قريبة الانتهاء', '#f79009'],
            'expired' => ['منتهية', '#98a2b3'],
            'revoked' => ['مبطلة', '#f04438'],
            'cancelled' => ['ملغاة', '#f04438'],
        ];
        [$statusText, $statusColor] = $statusMap[$status] ?? ['غير معروفة', '#98a2b3'];

        $currency = $policy->currency ?: 'LYD';
        $money = fn ($v) => '<span class="ltr">'.number_format((float) $v, 2).'</span> '.$currency;
        $date = fn ($d) => $d ? $d->format('Y/m/d') : '—';

        $companyName = $company->name_ar ?? config('app.name');
        $requestNumber = $policy->insuranceRequest?->request_number;

        $payMap = ['paid' => 'مسددة', 'pending' => 'بانتظار السداد', 'failed' => 'فاشلة', 'refunded' => 'مسترجعة'];

        $vehicleName = trim(($vehicle->make ?? '').' '.($vehicle->model ?? '')) ?: '—';
        $qrUrl = rtrim((string) config('app.url'), '/').'/api/v1/verify/'.$policy->serial_number;
    @endphp

    <htmlpagefooter name="pageFooter">
        <table style="width:100%;border-collapse:collapse;border-top:1px solid #d0d5dd">
            <tr>
                <td class="footer-note" style="padding-top:2mm">
                    وثيقة صادرة إلكترونياً بواسطة <span class="strong">{{ $companyName }}</span> ويمكن التحقق من صحتها إلكترونياً.
                </td>
                <td class="footer-code" style="padding-top:2mm">
                    <span class="ltr">{{ $policy->serial_number }}</span>
                </td>
            </tr>
        </table>
    </htmlpagefooter>

    {{-- ==================== BRAND HEADER ==================== --}}
    <table class="header-table">
        <tr>
            <td style="width:100%;background-color:#153e75;padding:8mm 10mm">
                <table class="header-table">
                    <tr>
                        <td style="width:19mm;vertical-align:middle;padding-left:4mm">
                            <table style="border-collapse:collapse">
                                <tr>
                                    <td class="logo-holder">
                                        @if($logo)
                                            <img src="{{ $logo }}" style="width:14mm;height:14mm" alt="logo">
                                        @else
                                            <div style="width:14mm;height:14mm"></div>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                        <td style="vertical-align:middle">
                            <div class="brand-name">{{ $companyName }}</div>
                            @if($company?->legal_name)
                                <div class="brand-meta">{{ $company->legal_name }}</div>
                            @endif
                            <div class="brand-meta">
                                @if($company?->phone)<span class="ltr">{{ $company->phone }}</span>@endif
                                @if($company?->phone && $company?->address) · @endif
                                {{ $company?->address }}
                            </div>
                        </td>
                        <td style="text-align:left;vertical-align:middle;width:52mm">
                            <div class="doc-title">وثيقة تأمين</div>
                            <div class="doc-sub">تأمين المركبات</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="page">

        {{-- ==================== HERO ==================== --}}
        <table class="doc-hero">
            <tr>
                <td style="width:38%">
                    <div class="hero-label">رقم الوثيقة</div>
                    <div class="hero-number"><span class="ltr">{{ $policy->policy_number }}</span></div>
                    <div class="hero-label" style="margin-top:2.4mm">الرقم التسلسلي</div>
                    <div class="hero-serial"><span class="ltr">{{ $policy->serial_number }}</span></div>
                </td>
                <td style="width:24%;text-align:center">
                    <barcode code="{{ $qrUrl }}" type="QR" size="0.8" error="M" disableborder="true" />
                    <div class="qr-caption" style="margin-top:1.4mm">امسح للتحقق</div>
                </td>
                <td style="width:38%;padding:0">
                    <table style="width:100%;border-collapse:collapse">
                        <tr>
                            <td class="status-text" style="background-color:{{ $statusColor }};padding:3.6mm 4mm">{{ $statusText }}</td>
                        </tr>
                        <tr>
                            <td style="padding:4.4mm 5mm">
                                <div class="hero-label">تاريخ الإصدار</div>
                                <div class="hero-number" style="font-size:13px"><span class="ltr">{{ $date($policy->issued_at ?? $policy->created_at) }}</span></div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- ==================== FIRST SECTION ==================== --}}
        <div class="section">
            <div class="section-title bold">أولاً: بيانات المؤمَّن له</div>
            <table class="section-table">
            <tr>
                <td class="label">الاسم</td>
                <td class="value">{{ $owner->name ?? '—' }}</td>
                <td class="label split">الرقم الوطني</td>
                <td class="value"><span class="ltr">{{ $owner->national_id ?? '—' }}</span></td>
            </tr>
            <tr>
                <td class="label">رقم الهاتف</td>
                <td class="value"><span class="ltr">{{ $owner->phone ?? '—' }}</span></td>
                <td class="label split">البريد الإلكتروني</td>
                <td class="value"><span class="ltr">{{ $owner->email ?? '—' }}</span></td>
            </tr>
        </table>
        </div>

        <div class="section">
            <div class="section-title bold">ثانياً: بيانات المركبة المؤمن عليها</div>
            <table class="section-table">
                <tr>
                    <td class="label">المركبة</td>
                    <td class="value">{{ $vehicleName }}</td>
                    <td class="label split">رقم اللوحة</td>
                    <td class="value"><span class="ltr">{{ $vehicle->plate_number ?? '—' }}</span></td>
                </tr>
                <tr>
                    <td class="label">سنة الصنع</td>
                    <td class="value"><span class="ltr">{{ $vehicle->year ?? '—' }}</span></td>
                    <td class="label split">رقم الهيكل (VIN)</td>
                    <td class="value"><span class="ltr">{{ $vehicle->vin ?? '—' }}</span></td>
                </tr>
            </table>
        </div>

        <div class="section">
            <div class="section-title bold">ثالثاً: بيانات التغطية التأمينية</div>
            <table class="section-table">
                <tr>
                    <td class="label">نوع التغطية</td>
                    <td class="value">{{ $plan->name_ar ?? '—' }}</td>
                    <td class="label split">المنتج التأميني</td>
                    <td class="value">{{ $product->name_ar ?? '—' }}</td>
                </tr>
                <tr>
                    <td class="label">مدة التأمين</td>
                    <td class="value">{{ ($plan->duration_months ?? '—') }} شهر</td>
                    <td class="label split">رقم الطلب</td>
                    <td class="value"><span class="ltr">{{ $requestNumber ?? '—' }}</span></td>
                </tr>
            </table>
        </div>

        <div class="section">
            <table class="summary-table financial-wrap">
                <tr>
                    <td style="width:49%;padding-left:1.6mm">
                        <table class="financial-box" style="width:100%;border-collapse:collapse">
                            <tr>
                                <td class="box-head bold" colspan="2">القسط والبيانات المالية</td>
                            </tr>
                            <tr class="box-row">
                                <td class="box-label">قيمة التأمين</td>
                                <td class="box-value">{!! $money($policy->price) !!}</td>
                            </tr>
                            <tr class="box-row">
                                <td class="box-label">رقم الفاتورة</td>
                                <td class="box-value"><span class="ltr">{{ $policy->invoice?->invoice_number ?? '—' }}</span></td>
                            </tr>
                            <tr class="box-row">
                                <td class="box-label">حالة السداد</td>
                                <td class="box-value">{{ $policy->invoice ? ($payMap[$policy->invoice->status] ?? $policy->invoice->status) : '—' }}</td>
                            </tr>
                            <tr class="total-row">
                                <td>الإجمالي</td>
                                <td style="text-align:left">{!! $money($policy->price) !!}</td>
                            </tr>
                        </table>
                    </td>
                    <td style="width:51%;padding-right:1.6mm">
                        <table class="validity-box" style="width:100%;border-collapse:collapse">
                            <tr>
                                <td class="box-head bold" colspan="2">مدة سريان الوثيقة</td>
                            </tr>
                            <tr class="box-row">
                                <td class="box-label">تبدأ من</td>
                                <td class="box-value"><span class="ltr">{{ $date($policy->starts_at) }}</span></td>
                            </tr>
                            <tr class="box-row">
                                <td class="box-label">تنتهي في</td>
                                <td class="box-value"><span class="ltr">{{ $date($policy->expires_at) }}</span></td>
                            </tr>
                            <tr class="box-row">
                                <td class="box-label">مدة الوثيقة</td>
                                <td class="box-value">{{ $plan->duration_months ?? '—' }} شهر</td>
                            </tr>
                            <tr class="box-row">
                                <td class="box-label">حالة الوثيقة</td>
                                <td class="box-value" style="color:{{ $statusColor }}">{{ $statusText }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>

        <div class="coverage-note">
            <div class="coverage-note-title bold">نطاق التغطية</div>
            <div class="coverage-note-body">
                {{ $snapshot['coverage_description'] ?? ($snapshot['terms'] ?? 'تخضع هذه الوثيقة لنطاق التغطية والاستثناءات والحدود الموضحة في شروط المنتج التأميني المعتمد، وتعد بيانات هذه الصفحة جزءاً من الوثيقة.') }}
            </div>
        </div>

        <table class="summary-table" style="margin-top:3.6mm">
            <tr>
                <td style="width:64%;padding-left:1.5mm;vertical-align:top">
                    <div class="legal-box" style="margin-top:0">
                        <div class="legal-title bold">الشروط والتنبيهات العامة</div>
                        <div class="legal-text">
                            <div class="legal-item">1. تعد هذه الوثيقة وجدولها والشروط والاستثناءات والملحقات - إن وجدت - وحدة واحدة ومتكاملة.</div>
                            <div class="legal-item">2. يجب على المؤمن له التحقق من صحة البيانات الواردة بالوثيقة وإبلاغ الشركة بأي خطأ فوراً.</div>
                            <div class="legal-item">3. تسري التغطية خلال المدة المبينة أعلاه وفق حدود وشروط المنتج التأميني المعتمد لدى الشركة.</div>
                            <div class="legal-item">4. في حال وقوع حادث، يتم اتباع إجراءات الإبلاغ والمطالبة المعتمدة لدى الشركة وإبراز رقم هذه الوثيقة.</div>
                            <div class="legal-item">5. جميع المبالغ مبينة بالدينار الليبي ما لم ينص على خلاف ذلك.</div>
                        </div>
                    </div>
                </td>
                <td style="width:36%;padding-right:1.5mm;vertical-align:top">
                    <div class="verification-box">
                        <div class="verify-title bold">التحقق الإلكتروني</div>
                        <div class="verify-text">
                            يمكن التحقق من صحة الوثيقة عبر مسح رمز QR أو باستخدام الرقم التسلسلي التالي:
                            <br><br>
                            <span class="ltr strong" style="font-size:9px;color:#153e75">{{ $policy->serial_number }}</span>
                            <br><br>
                            تاريخ إنشاء النسخة: <span class="ltr">{{ $generatedAt->format('Y/m/d H:i') }}</span>
                        </div>
                    </div>
                </td>
            </tr>
        </table>

        <table class="sign-table">
            <tr>
                <td>
                    <div class="sign-space"></div>
                    <div class="sign-line">توقيع المؤمن له</div>
                </td>
                <td>
                    <div class="sign-space"></div>
                    <div class="sign-line">الموظف المختص</div>
                </td>
                <td>
                    <div class="sign-space"></div>
                    <div class="sign-line">ختم وتوقيع الشركة</div>
                </td>
            </tr>
        </table>
        </div>

</body>
</html>