<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />

    <style>
        @page {
            margin-top: 0;
            margin-right: 0;
            margin-bottom: 40mm;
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
            background-color: #ffffff;
            font-size: 10px;
            line-height: 1.55;
        }

        .ltr {
            direction: ltr;
            unicode-bidi: embed;
        }

        .brand-name {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 17px;
            color: #ffffff;
            line-height: 1.25;
        }

        .brand-meta {
            font-size: 8.6px;
            color: #cbd5f5;
            line-height: 1.6;
        }

        .doc-title {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 25px;
            color: #ffffff;
            line-height: 1.05;
        }

        .doc-sub {
            font-family: 'cairosemibold', 'cairo', sans-serif;
            font-size: 9px;
            color: #cbd5f5;
        }

        .hero-label {
            font-size: 8.4px;
            color: #667085;
        }

        .hero-value {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 17px;
            color: #101828;
            line-height: 1.25;
        }

        .hero-serial {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 14px;
            color: #465fff;
            letter-spacing: 1px;
        }

        .qr-caption {
            font-size: 7.4px;
            color: #667085;
        }

        .card-head {
            font-family: 'cairosemibold', 'cairo', sans-serif;
            font-size: 10px;
            color: #344054;
        }

        .field-label {
            font-size: 9px;
            color: #475467;
        }

        .field-value {
            font-size: 9.6px;
            color: #101828;
            font-family: 'cairosemibold', 'cairo', sans-serif;
            text-align: left;
        }

        .panel-head {
            font-family: 'cairosemibold', 'cairo', sans-serif;
            font-size: 10.5px;
            color: #ffffff;
        }

        .money-label {
            font-size: 9.6px;
            color: #475467;
        }

        .money-value {
            font-size: 9.6px;
            color: #101828;
            font-family: 'cairosemibold', 'cairo', sans-serif;
            text-align: left;
            direction: ltr;
        }

        .total-label {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 11px;
            color: #3641f5;
        }

        .total-value {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 14px;
            color: #3641f5;
            text-align: left;
            direction: ltr;
        }

        .date-value {
            font-family: 'cairosemibold', 'cairo', sans-serif;
            font-size: 12px;
            color: #101828;
        }

        .status-text {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 13px;
            color: #ffffff;
            text-align: center;
        }

        .section-title {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 11.5px;
            color: #101828;
        }

        .terms-body {
            font-size: 9.4px;
            color: #475467;
            line-height: 2.1;
        }

        .sign-text {
            font-size: 8.4px;
            color: #667085;
        }
    </style>
</head>

<body>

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
        $companyPhone = $company?->phone;
        $companyAddress = $company?->address;
        $requestNumber = $policy->insuranceRequest?->request_number;

        $totalDays = ($policy->starts_at && $policy->expires_at)
            ? max(1, (int) round($policy->starts_at->diffInDays($policy->expires_at)))
            : 1;
        $elapsed = $policy->starts_at
            ? max(0, min($totalDays, (int) round($policy->starts_at->diffInDays(now()))))
            : 0;
        $percent = (int) round(($elapsed / $totalDays) * 100);

        $payMap = ['paid' => 'مسددة', 'pending' => 'بانتظار السداد', 'failed' => 'فاشلة', 'refunded' => 'مسترجعة'];

        $vehicleName = trim(($vehicle->make ?? '').' '.($vehicle->model ?? '')) ?: '—';

        // Four rows per card so the three columns line up exactly.
        $ownerRows = [
            ['الاسم', $owner->name ?? '—', false],
            ['رقم الهاتف', $owner->phone ?? '—', true],
            ['الرقم الوطني', $owner->national_id ?? '—', true],
            ['البريد الإلكتروني', $owner->email ?? '—', true],
        ];
        $vehicleRows = [
            ['المركبة', $vehicleName, false],
            ['رقم اللوحة', $vehicle->plate_number ?? '—', false],
            ['سنة الصنع', $vehicle->year ?? '—', true],
            ['رقم الهيكل (VIN)', $vehicle->vin ?? '—', true],
        ];
        $coverageRows = [
            ['نوع التغطية', $plan->name_ar ?? '—', false],
            ['المنتج', $product->name_ar ?? '—', false],
            ['مدة التأمين', ($plan->duration_months ?? '—').' شهر', false],
            ['رقم الطلب', $requestNumber ?? '—', true],
        ];
    @endphp

    {{-- ==================== BRAND HEADER ==================== --}}
    <table style="width:100%;border-collapse:collapse">
        <tr>
            <td style="background-color:#465fff;padding:8.5mm 9mm">
                <table style="width:100%;border-collapse:collapse">
                    <tr>
                        <td style="width:19mm;vertical-align:middle;padding-left:4mm">
                            <table style="border-collapse:collapse">
                                <tr>
                                    <td style="background-color:#ffffff;padding:1.6mm">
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
                                @if($companyPhone)<span class="ltr">{{ $companyPhone }}</span>@endif
                                @if($companyPhone && $companyAddress) · @endif
                                {{ $companyAddress }}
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

    <div style="padding:0 9mm">

        {{-- ==================== HERO ==================== --}}
        <table style="width:100%;border-collapse:collapse;margin-top:9.5mm;margin-bottom:9mm">
            <tr>
                <td style="width:40%;border:1px solid #dbe2ff;background-color:#f8faff;padding:7mm 6mm;vertical-align:middle">
                    <div class="hero-label">رقم الوثيقة</div>
                    <div class="hero-value"><span class="ltr">{{ $policy->policy_number }}</span></div>
                    <div class="hero-label" style="margin-top:2.6mm">الرقم التسلسلي</div>
                    <div class="hero-serial"><span class="ltr">{{ $policy->serial_number }}</span></div>
                </td>
                <td style="width:23%;border:1px solid #dbe2ff;background-color:#f8faff;padding:7mm 2mm;vertical-align:middle;text-align:center">
                    <barcode code="{{ $qrUrl }}" type="QR" size="0.82" error="M" disableborder="true" />
                    <div class="qr-caption" style="margin-top:1.4mm">امسح للتحقق</div>
                </td>
                <td style="width:37%;border:1px solid #dbe2ff;background-color:#f8faff;padding:0;vertical-align:middle">
                    <table style="width:100%;border-collapse:collapse">
                        <tr>
                            <td class="status-text" style="background-color:{{ $statusColor }};padding:3.6mm 4mm">{{ $statusText }}</td>
                        </tr>
                        <tr>
                            <td style="padding:4.4mm 5mm">
                                <div class="hero-label">تاريخ الإصدار</div>
                                <div class="date-value"><span class="ltr">{{ $date($policy->issued_at ?? $policy->created_at) }}</span></div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- ==================== INFO CARDS ==================== --}}
        <table style="width:100%;border-collapse:collapse;margin-bottom:9mm">
            <tr>
                @foreach ([['بيانات المؤمَّن له', $ownerRows], ['بيانات المركبة', $vehicleRows], ['تفاصيل التغطية', $coverageRows]] as $index => [$heading, $rows])
                    <td style="width:33.34%;vertical-align:top;padding:{{ $index === 0 ? '0 0 0 1.6mm' : ($index === 2 ? '0 1.6mm 0 0' : '0 1.6mm') }}">
                        <table style="width:100%;border-collapse:collapse;border:1px solid #e4e7ec">
                            <tr>
                                <td class="card-head" style="background-color:#f2f4f7;border-bottom:1px solid #e4e7ec;padding:4mm 3.6mm">{{ $heading }}</td>
                            </tr>
                            <tr>
                                <td style="padding:0">
                                    <table style="width:100%;border-collapse:collapse">
                                        @foreach ($rows as $i => [$label, $value, $ltrValue])
                                            <tr>
                                                <td class="field-label" style="padding:3.8mm 3.6mm;{{ $i < count($rows) - 1 ? 'border-bottom:1px solid #f2f4f7' : '' }}">{{ $label }}</td>
                                                <td class="field-value" style="padding:3.8mm 3.6mm;{{ $i < count($rows) - 1 ? 'border-bottom:1px solid #f2f4f7' : '' }}">
                                                    @if($ltrValue)<span class="ltr">{{ $value }}</span>@else{{ $value }}@endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                @endforeach
            </tr>
        </table>

        {{-- ==================== MONEY + VALIDITY ==================== --}}
        <table style="width:100%;border-collapse:collapse;margin-bottom:9mm">
            <tr>
                <td style="width:44%;vertical-align:top;padding-left:1.6mm">
                    <table style="width:100%;border-collapse:collapse;border:1px solid #e4e7ec">
                        <tr>
                            <td class="panel-head" style="background-color:#101828;padding:4mm 3.6mm">الملخص المالي</td>
                        </tr>
                        <tr>
                            <td style="padding:0">
                                <table style="width:100%;border-collapse:collapse">
                                    <tr>
                                        <td class="money-label" style="padding:3.9mm 3.6mm;border-bottom:1px solid #f2f4f7">قيمة التأمين</td>
                                        <td class="money-value" style="padding:3.9mm 3.6mm;border-bottom:1px solid #f2f4f7">{!! $money($policy->price) !!}</td>
                                    </tr>
                                    <tr>
                                        <td class="money-label" style="padding:3.9mm 3.6mm;border-bottom:1px solid #f2f4f7">رقم الفاتورة</td>
                                        <td class="money-value" style="padding:3.9mm 3.6mm;border-bottom:1px solid #f2f4f7"><span class="ltr">{{ $policy->invoice?->invoice_number ?? '—' }}</span></td>
                                    </tr>
                                    <tr>
                                        <td class="money-label" style="padding:3.9mm 3.6mm;border-bottom:1px solid #f2f4f7">حالة السداد</td>
                                        <td class="money-value" style="padding:3.9mm 3.6mm;border-bottom:1px solid #f2f4f7">
                                            {{ $policy->invoice ? ($payMap[$policy->invoice->status] ?? $policy->invoice->status) : '—' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="total-label" style="background-color:#ecf3ff;border-top:2px solid #465fff;padding:4.6mm 3.6mm">الإجمالي</td>
                                        <td class="total-value" style="background-color:#ecf3ff;border-top:2px solid #465fff;padding:4.6mm 3.6mm">{!! $money($policy->price) !!}</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </td>

                <td style="width:56%;vertical-align:top;padding-right:1.6mm">
                    <table style="width:100%;border-collapse:collapse;border:1px solid #e4e7ec">
                        <tr>
                            <td class="panel-head" style="background-color:#465fff;padding:4mm 3.6mm">فترة السريان</td>
                        </tr>
                        <tr>
                            <td style="padding:0">
                                <table style="width:100%;border-collapse:collapse">
                                    <tr>
                                        <td class="money-label" style="padding:3.9mm 3.6mm;border-bottom:1px solid #f2f4f7">تبدأ من</td>
                                        <td class="date-value" style="padding:3.9mm 3.6mm;border-bottom:1px solid #f2f4f7;text-align:left"><span class="ltr">{{ $date($policy->starts_at) }}</span></td>
                                    </tr>
                                    <tr>
                                        <td class="money-label" style="padding:3.9mm 3.6mm;border-bottom:1px solid #f2f4f7">تنتهي في</td>
                                        <td class="date-value" style="padding:3.9mm 3.6mm;border-bottom:1px solid #f2f4f7;text-align:left"><span class="ltr">{{ $date($policy->expires_at) }}</span></td>
                                    </tr>
                                    <tr>
                                        <td class="money-label" style="padding:3.9mm 3.6mm;border-bottom:1px solid #f2f4f7">مدة الوثيقة</td>
                                        <td class="money-value" style="padding:3.9mm 3.6mm;border-bottom:1px solid #f2f4f7">{{ $totalDays }} يوم</td>
                                    </tr>
                                    <tr>
                                        <td colspan="2" style="padding:4mm 3.6mm 4.6mm">
                                            <table style="width:100%;border-collapse:collapse;margin-bottom:2.2mm">
                                                <tr>
                                                    <td class="money-label" style="padding:0">انقضاء مدة الوثيقة</td>
                                                    <td class="money-value" style="padding:0">{{ $percent }}%</td>
                                                </tr>
                                            </table>
                                            <table style="width:100%;border-collapse:collapse">
                                                <tr>
                                                    @if($percent > 0 && $percent < 100)
                                                        <td style="width:{{ 100 - $percent }}%;height:3mm;background-color:#eaecf0"></td>
                                                        <td style="width:{{ $percent }}%;height:3mm;background-color:{{ $statusColor }}"></td>
                                                    @elseif($percent >= 100)
                                                        <td style="width:100%;height:3mm;background-color:{{ $statusColor }}"></td>
                                                    @else
                                                        <td style="width:100%;height:3mm;background-color:#eaecf0"></td>
                                                    @endif
                                                </tr>
                                            </table>
                                            <div class="hero-label" style="margin-top:2.4mm">
                                                مضى {{ $elapsed }} من {{ $totalDays }} يوم
                                            </div>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- ==================== TERMS + VERIFICATION ==================== --}}
        <table style="width:100%;border-collapse:collapse;margin-bottom:9mm">
            <tr>
                <td style="width:62%;vertical-align:top;padding-left:1.6mm">
                    <table style="width:100%;border-collapse:collapse;border:1px solid #e4e7ec;background-color:#fcfcfd;height:100%">
                        <tr>
                            <td style="padding:6mm 6mm 6mm 4mm;border-right:3px solid #465fff;vertical-align:top">
                                <div class="section-title" style="margin-bottom:3mm">الشروط والأحكام</div>
                                <div class="terms-body">
                                    <div style="margin-bottom:2.6mm">• {{ $snapshot['terms'] ?? 'وثيقة تأمين المركبات — الشروط العامة المعتمدة لدى الشركة.' }}</div>
                                    <div style="margin-bottom:2.6mm">• تُعد هذه الوثيقة صحيحة وسارية بمجرد إصدارها إلكترونياً، وتُقرأ مع الجدول والشروط المرفقة.</div>
                                    <div style="margin-bottom:2.6mm">• يجب إبراز هذه الوثيقة عند التحقق أو عند وقوع أي حادث، ولمرة واحدة عند الطلب الرسمي.</div>
                                    <div>• جميع المبالغ الموضحة بالدينار الليبي ما لم يُذكر خلاف ذلك.</div>
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>

                <td style="width:38%;vertical-align:top;padding-right:1.6mm">
                    <table style="width:100%;border-collapse:collapse;border:1px solid #dbe2ff;background-color:#f8faff;height:100%">
                        <tr>
                            <td style="padding:6mm 6mm;vertical-align:top">
                                <div class="section-title" style="margin-bottom:3mm">التحقق من الوثيقة</div>
                                <div class="terms-body">
                                    يمكن التحقق من صحة الوثيقة في أي وقت عبر مسح رمز QR أعلاه، أو بإدخال الرقم التسلسلي
                                    <br><span class="ltr" style="font-family:'cairosemibold'">{{ $policy->serial_number }}</span><br>
                                    في تطبيق التحقق الرسمي.
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

    </div>

    {{-- ==================== PAGE FOOTER (signatures + legal line) ==================== --}}
    <htmlpagefooter name="pageFooter">
        <table style="width:100%;border-collapse:collapse">
            <tr>
                <td style="width:50%;text-align:center">
                    <div style="width:52mm;border-top:1px solid #98a2b3;margin-bottom:2.2mm"></div>
                    <span class="sign-text">توقيع المؤمَّن له</span>
                </td>
                <td style="width:50%;text-align:center">
                    <div style="width:52mm;border-top:1px solid #98a2b3;margin-bottom:2.2mm"></div>
                    <span class="sign-text">ختم الشركة</span>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="padding-top:8mm">
                    <table style="width:100%;border-collapse:collapse">
                        <tr>
                            <td style="border-top:1.5px solid #e4e7ec;padding:4mm 9mm 0;font-size:8px;color:#667085">
                                وثيقة صادرة إلكترونياً بواسطة
                                <span style="font-family:'cairosemibold';color:#465fff">{{ $companyName }}</span>
                                — لا تحتاج إلى توقيع يدوي للتحقق منها
                            </td>
                            <td style="border-top:1.5px solid #e4e7ec;padding:4mm 9mm 0;font-size:8px;color:#667085;text-align:left">
                                <span class="ltr">{{ $policy->serial_number }}</span> · {{ $generatedAt->format('Y/m/d H:i') }}
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </htmlpagefooter>

</body>

</html>
