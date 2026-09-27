<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />

    <style>
        @page {
            margin: 0;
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
            line-height: 1.5;
        }

        .ltr {
            direction: ltr;
            unicode-bidi: embed;
        }

        .brand-name {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 14px;
            color: #101828;
            line-height: 1.2;
        }

        .brand-meta {
            font-size: 8px;
            color: #667085;
            line-height: 1.5;
        }

        .doc-title {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 21px;
            color: #465fff;
            line-height: 1.05;
        }

        .doc-sub {
            font-family: 'cairosemibold', 'cairo', sans-serif;
            font-size: 8.6px;
            color: #667085;
        }

        .field-label {
            font-size: 7.6px;
            color: #667085;
        }

        .hero-number {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 14px;
            color: #101828;
            line-height: 1.3;
        }

        .hero-serial {
            font-family: 'cairosemibold', 'cairo', sans-serif;
            font-size: 12px;
            color: #465fff;
        }

        .qr-caption {
            font-size: 7.2px;
            color: #667085;
        }

        .box-head {
            font-family: 'cairosemibold', 'cairo', sans-serif;
            font-size: 9px;
            color: #344054;
        }

        .panel-head {
            font-family: 'cairosemibold', 'cairo', sans-serif;
            font-size: 9.2px;
            color: #ffffff;
        }

        .row-label {
            font-size: 7.8px;
            color: #667085;
        }

        .row-value {
            font-family: 'cairosemibold', 'cairo', sans-serif;
            font-size: 9.2px;
            color: #101828;
        }

        .money-lbl {
            font-size: 9px;
            color: #475467;
        }

        .money-val {
            font-size: 9px;
            text-align: left;
            direction: ltr;
            font-family: 'cairosemibold', 'cairo', sans-serif;
            color: #101828;
        }

        .total-lbl {
            font-family: 'cairoblack', 'cairo', sans-serif;
            color: #3641f5;
            font-size: 10px;
        }

        .total-val {
            text-align: left;
            direction: ltr;
            font-family: 'cairoblack', 'cairo', sans-serif;
            color: #3641f5;
            font-size: 12px;
        }

        .date-label {
            font-size: 7.8px;
            color: #667085;
        }

        .date-value {
            font-family: 'cairosemibold', 'cairo', sans-serif;
            font-size: 11px;
            color: #101828;
        }

        .terms-title {
            font-family: 'cairosemibold', 'cairo', sans-serif;
            font-size: 9.2px;
            color: #101828;
        }

        .terms-list {
            font-size: 8.4px;
            color: #475467;
            line-height: 1.8;
        }

        .sign-text {
            font-size: 8px;
            color: #667085;
        }

        .footer-text {
            font-size: 7.8px;
            color: #667085;
        }

        .footer-brand {
            font-family: 'cairosemibold', 'cairo', sans-serif;
            color: #465fff;
        }

        .pill {
            font-family: 'cairoblack', 'cairo', sans-serif;
            font-size: 9.4px;
            color: #ffffff;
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

        $totalDays = ($policy->starts_at && $policy->expires_at)
            ? max(1, (int) round($policy->starts_at->diffInDays($policy->expires_at)))
            : 1;
        $elapsed = $policy->starts_at
            ? max(0, min($totalDays, (int) round($policy->starts_at->diffInDays(now()))))
            : 0;
        $percent = (int) round(($elapsed / $totalDays) * 100);
        $barColor = $status === 'active' ? '#12b76a' : ($status === 'expiring_soon' ? '#f79009' : '#98a2b3');

        $payMap = ['paid' => 'مسددة', 'pending' => 'بانتظار السداد', 'failed' => 'فاشلة', 'refunded' => 'مسترجعة'];
    @endphp

    <div style="height:8mm;background-color:#465fff"></div>
    <div style="height:1.4mm;background-color:#3641f5"></div>

    <div style="padding:7mm 9mm 5mm">

        {{-- ==================== HEADER ==================== --}}
        <table style="width:100%;border-collapse:collapse;margin-bottom:4mm">
            <tr>
                <td style="width:15mm;vertical-align:middle">
                    @if($logo)
                        <img src="{{ $logo }}" style="width:14mm;height:14mm" alt="logo">
                    @endif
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
                <td style="vertical-align:middle;text-align:left">
                    <div class="doc-title">وثيقة تأمين</div>
                    <div class="doc-sub">تأمين المركبات · {{ $product->name_ar ?? 'تأمين مركبة' }}</div>
                </td>
            </tr>
        </table>

        <div style="border-top:2px solid #e4e7ec;margin-bottom:4mm"></div>

        {{-- ==================== HERO ==================== --}}
        <table style="width:100%;border-collapse:collapse;margin-bottom:4mm">
            <tr>
                <td style="width:42%;background-color:#f8faff;border:1px solid #dbe2ff;padding:4mm 4.5mm;vertical-align:middle">
                    <div class="field-label">رقم الوثيقة</div>
                    <div class="hero-number"><span class="ltr">{{ $policy->policy_number }}</span></div>
                    <div class="field-label" style="margin-top:1.4mm">الرقم التسلسلي</div>
                    <div class="hero-serial"><span class="ltr">{{ $policy->serial_number }}</span></div>
                </td>
                <td style="width:22%;background-color:#f8faff;border:1px solid #dbe2ff;padding:4mm 2mm;vertical-align:middle;text-align:center">
                    <barcode code="{{ $qrUrl }}" type="QR" size="0.8" error="M" disableborder="true" />
                    <div class="qr-caption">امسح للتحقق</div>
                </td>
                <td style="width:36%;background-color:#f8faff;border:1px solid #dbe2ff;padding:4mm 4.5mm;vertical-align:middle;text-align:left">
                    <div class="field-label">حالة الوثيقة</div>
                    <table style="border-collapse:collapse;margin-top:1.4mm">
                        <tr>
                            <td class="pill" style="background-color:{{ $statusColor }};padding:1.6mm 4.5mm">{{ $statusText }}</td>
                        </tr>
                    </table>
                    <div class="field-label" style="margin-top:2.4mm">تاريخ الإصدار</div>
                    <div class="date-value" style="font-size:9.4px"><span class="ltr">{{ $date($policy->issued_at ?? $policy->created_at) }}</span></div>
                </td>
            </tr>
        </table>

        {{-- ==================== INFO CARDS ==================== --}}
        <table style="width:100%;border-collapse:collapse;margin-bottom:3mm">
            <tr>
                <td style="width:33.34%;border:1px solid #e4e7ec;vertical-align:top;padding:0">
                    <table style="width:100%;border-collapse:collapse">
                        <tr>
                            <td class="box-head" style="background-color:#f2f4f7;border-bottom:1px solid #e4e7ec;padding:2.2mm 3mm">بيانات المؤمَّن له</td>
                        </tr>
                        <tr>
                            <td style="padding:1.4mm 3mm 2mm">
                                <div style="padding:1.2mm 0;border-bottom:1px solid #f2f4f7">
                                    <div class="row-label">الاسم</div>
                                    <div class="row-value">{{ $owner->name ?? '—' }}</div>
                                </div>
                                <div style="padding:1.2mm 0;border-bottom:1px solid #f2f4f7">
                                    <div class="row-label">رقم الهاتف</div>
                                    <div class="row-value"><span class="ltr">{{ $owner->phone ?? '—' }}</span></div>
                                </div>
                                <div style="padding:1.2mm 0">
                                    <div class="row-label">الرقم الوطني</div>
                                    <div class="row-value"><span class="ltr">{{ $owner->national_id ?? '—' }}</span></div>
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>

                <td style="width:33.33%;border:1px solid #e4e7ec;vertical-align:top;padding:0">
                    <table style="width:100%;border-collapse:collapse">
                        <tr>
                            <td class="box-head" style="background-color:#f2f4f7;border-bottom:1px solid #e4e7ec;padding:2.2mm 3mm">بيانات المركبة</td>
                        </tr>
                        <tr>
                            <td style="padding:1.4mm 3mm 2mm">
                                <div style="padding:1.2mm 0;border-bottom:1px solid #f2f4f7">
                                    <div class="row-label">المركبة</div>
                                    <div class="row-value">{{ trim(($vehicle->make ?? '').' '.($vehicle->model ?? '')) ?: '—' }}</div>
                                </div>
                                <div style="padding:1.2mm 0;border-bottom:1px solid #f2f4f7">
                                    <div class="row-label">رقم اللوحة</div>
                                    <div class="row-value">{{ $vehicle->plate_number ?? '—' }}</div>
                                </div>
                                <div style="padding:1.2mm 0;border-bottom:1px solid #f2f4f7">
                                    <div class="row-label">سنة الصنع</div>
                                    <div class="row-value"><span class="ltr">{{ $vehicle->year ?? '—' }}</span></div>
                                </div>
                                <div style="padding:1.2mm 0">
                                    <div class="row-label">رقم الهيكل (VIN)</div>
                                    <div class="row-value"><span class="ltr">{{ $vehicle->vin ?? '—' }}</span></div>
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>

                <td style="width:33.33%;border:1px solid #e4e7ec;vertical-align:top;padding:0">
                    <table style="width:100%;border-collapse:collapse">
                        <tr>
                            <td class="box-head" style="background-color:#f2f4f7;border-bottom:1px solid #e4e7ec;padding:2.2mm 3mm">تفاصيل التغطية</td>
                        </tr>
                        <tr>
                            <td style="padding:1.4mm 3mm 2mm">
                                <div style="padding:1.2mm 0;border-bottom:1px solid #f2f4f7">
                                    <div class="row-label">نوع الوثيقة</div>
                                    <div class="row-value">{{ $plan->name_ar ?? '—' }}</div>
                                </div>
                                <div style="padding:1.2mm 0;border-bottom:1px solid #f2f4f7">
                                    <div class="row-label">المنتج</div>
                                    <div class="row-value">{{ $product->name_ar ?? '—' }}</div>
                                </div>
                                <div style="padding:1.2mm 0;border-bottom:1px solid #f2f4f7">
                                    <div class="row-label">مدة التأمين</div>
                                    <div class="row-value">{{ $plan->duration_months ?? '—' }} شهر</div>
                                </div>
                                <div style="padding:1.2mm 0">
                                    <div class="row-label">سريان الوثيقة</div>
                                    <div class="row-value">من <span class="ltr">{{ $date($policy->starts_at) }}</span> إلى <span class="ltr">{{ $date($policy->expires_at) }}</span></div>
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- ==================== MONEY + VALIDITY ==================== --}}
        <table style="width:100%;border-collapse:collapse;margin-bottom:3mm">
            <tr>
                <td style="width:44%;border:1px solid #e4e7ec;vertical-align:top;padding:0">
                    <table style="width:100%;border-collapse:collapse">
                        <tr>
                            <td colspan="2" class="panel-head" style="background-color:#101828;padding:2.4mm 3mm">الملخص المالي</td>
                        </tr>
                        <tr>
                            <td class="money-lbl" style="padding:2.1mm 3mm;border-bottom:1px solid #f2f4f7">قيمة التأمين</td>
                            <td class="money-val" style="padding:2.1mm 3mm;border-bottom:1px solid #f2f4f7">{!! $money($policy->price) !!}</td>
                        </tr>
                        @if($policy->invoice)
                            <tr>
                                <td class="money-lbl" style="padding:2.1mm 3mm;border-bottom:1px solid #f2f4f7">رقم الفاتورة</td>
                                <td class="money-val" style="padding:2.1mm 3mm;border-bottom:1px solid #f2f4f7"><span class="ltr">{{ $policy->invoice->invoice_number }}</span></td>
                            </tr>
                            <tr>
                                <td class="money-lbl" style="padding:2.1mm 3mm;border-bottom:1px solid #f2f4f7">حالة السداد</td>
                                <td class="money-val" style="padding:2.1mm 3mm;border-bottom:1px solid #f2f4f7">{{ $payMap[$policy->invoice->status] ?? $policy->invoice->status }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="total-lbl" style="background-color:#ecf3ff;border-top:2px solid #465fff;padding:2.1mm 3mm">الإجمالي</td>
                            <td class="total-val" style="background-color:#ecf3ff;border-top:2px solid #465fff;padding:2.1mm 3mm">{!! $money($policy->price) !!}</td>
                        </tr>
                    </table>
                </td>

                <td style="width:56%;border:1px solid #e4e7ec;vertical-align:top;padding:0">
                    <table style="width:100%;border-collapse:collapse">
                        <tr>
                            <td colspan="2" class="panel-head" style="background-color:#465fff;padding:2.4mm 3mm">فترة السريان</td>
                        </tr>
                        <tr>
                            <td class="date-label" style="padding:2.1mm 3mm;border-bottom:1px solid #f2f4f7">تبدأ من</td>
                            <td class="date-value" style="padding:2.1mm 3mm;border-bottom:1px solid #f2f4f7;text-align:left"><span class="ltr">{{ $date($policy->starts_at) }}</span></td>
                        </tr>
                        <tr>
                            <td class="date-label" style="padding:2.1mm 3mm;border-bottom:1px solid #f2f4f7">تنتهي في</td>
                            <td class="date-value" style="padding:2.1mm 3mm;border-bottom:1px solid #f2f4f7;text-align:left"><span class="ltr">{{ $date($policy->expires_at) }}</span></td>
                        </tr>
                        <tr>
                            <td colspan="2" style="padding:2.6mm 3mm 2.8mm">
                                <table style="width:100%;border-collapse:collapse">
                                    <tr>
                                        @if($percent > 0 && $percent < 100)
                                            <td style="width:{{ 100 - $percent }}%;height:2.2mm;background-color:#eaecf0"></td>
                                            <td style="width:{{ $percent }}%;height:2.2mm;background-color:{{ $barColor }}"></td>
                                        @elseif($percent >= 100)
                                            <td style="width:100%;height:2.2mm;background-color:{{ $barColor }}"></td>
                                        @else
                                            <td style="width:100%;height:2.2mm;background-color:#eaecf0"></td>
                                        @endif
                                    </tr>
                                </table>
                                <div class="row-label" style="margin-top:1.4mm">
                                    مضى {{ $percent }}% من مدة الوثيقة · {{ $elapsed }} من {{ $totalDays }} يوم
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- ==================== TERMS ==================== --}}
        <div style="border:1px solid #e4e7ec;background-color:#fcfcfd;padding:2.8mm 3.4mm;margin-bottom:3mm">
            <div style="border-inline-start:3px solid #465fff;padding-inline-start:3mm">
                <div class="terms-title" style="margin-bottom:1.2mm">الشروط والأحكام</div>
                <div class="terms-list">
                    • {{ $snapshot['terms'] ?? 'وثيقة تأمين المركبات — الشروط العامة المعتمدة لدى الشركة.' }}<br>
                    • تُعد هذه الوثيقة صحيحة وسارية بمجرد إصدارها إلكترونياً، وتُقرأ مع الجدول والشروط المرفقة.<br>
                    • يجب إبراز هذه الوثيقة عند التحقق أو عند وقوع أي حادث، ولمرة واحدة عند الطلب الرسمي.<br>
                    • جميع المبالغ الموضحة بالدينار الليبي ما لم يُذكر خلاف ذلك.
                </div>
            </div>
        </div>

        {{-- ==================== SIGNATURES ==================== --}}
        <table style="width:100%;border-collapse:collapse;margin-top:5mm">
            <tr>
                <td style="width:50%;text-align:center;padding-top:1.8mm">
                    <div style="width:40mm;border-top:1px solid #98a2b3;margin-bottom:1.4mm"></div>
                    <span class="sign-text">توقيع المؤمَّن له</span>
                </td>
                <td style="width:50%;text-align:center;padding-top:1.8mm">
                    <div style="width:40mm;border-top:1px solid #98a2b3;margin-bottom:1.4mm"></div>
                    <span class="sign-text">ختم الشركة</span>
                </td>
            </tr>
        </table>

        {{-- ==================== FOOTER ==================== --}}
        <div style="margin-top:5mm;border-top:1px solid #e4e7ec;padding-top:2.2mm">
            <table style="width:100%;border-collapse:collapse">
                <tr>
                    <td class="footer-text" style="text-align:right">
                        وثيقة صادرة إلكترونياً بواسطة <span class="footer-brand">{{ $companyName }}</span>
                    </td>
                    <td class="footer-text" style="text-align:left">
                        <span class="ltr">{{ $policy->serial_number }} · {{ $generatedAt->format('Y/m/d H:i') }}</span>
                    </td>
                </tr>
            </table>
        </div>

    </div>

</body>

</html>
