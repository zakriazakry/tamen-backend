<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: cairo, sans-serif; }
        body { color: #0f172a; }
        .header { border-bottom: 3px solid #465fff; padding-bottom: 12px; margin-bottom: 16px; }
        .brand { font-size: 20px; font-weight: bold; color: #465fff; }
        .muted { color: #64748b; font-size: 11px; }
        .title { font-size: 18px; font-weight: bold; margin: 14px 0 4px; }
        .grid { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .grid td { border: 1px solid #e2e8f0; padding: 9px 10px; font-size: 12px; }
        .grid .label { background: #f1f5f9; color: #475569; width: 34%; }
        .grid .value { font-weight: bold; }
        .total { background: #eef2ff; }
        .codes { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .codes th { background: #465fff; color: #fff; padding: 6px; font-size: 11px; }
        .codes td { border: 1px solid #e2e8f0; padding: 5px 8px; font-size: 12px; text-align: center; letter-spacing: 2px; }
        .codes tr:nth-child(even) td { background: #f8fafc; }
        .note { margin-top: 18px; font-size: 10px; color: #64748b; }
        .stamp { margin-top: 26px; font-size: 11px; color: #334155; }
    </style>
</head>
<body>
    <div class="header">
        @if (!empty($logo))
            <img src="{{ $logo }}" style="height:42px;float:left;" alt="logo">
        @endif
        <div class="brand">{{ config('app.name') }}</div>
        <div class="muted">مستند إصدار كروت تعبئة — ليس فاتورة بيع</div>
    </div>

    <div class="title">إصدار دفعة كروت تعبئة</div>
    <div class="muted">تاريخ الإصدار: {{ $generatedAt->format('Y-m-d H:i') }}</div>

    <table class="grid">
        <tr>
            <td class="label">رقم الدفعة</td>
            <td class="value">{{ $batch->batch_number }}</td>
            <td class="label">رقم مستند الإصدار</td>
            <td class="value">{{ $batch->batch_number }}</td>
        </tr>
        <tr>
            <td class="label">فئة الكرت</td>
            <td class="value">{{ $amountLabel }} {{ $currency }}</td>
            <td class="label">عدد الكروت</td>
            <td class="value">{{ $batch->quantity }}</td>
        </tr>
        <tr>
            <td class="label">القيمة الاسمية الإجمالية</td>
            <td class="value total">{{ $totalValue }} {{ $currency }}</td>
            <td class="label">المدير المصدر</td>
            <td class="value">{{ $batch->creator?->name ?? '—' }}</td>
        </tr>
    </table>

    @if (!empty($codes))
        <div class="title" style="font-size:14px;">قائمة الأكواد (نسخة تسليم)</div>
        <table class="codes">
            <thead>
                <tr><th style="width:40px;">#</th><th>رمز الكرت</th></tr>
            </thead>
            <tbody>
                @foreach ($codes as $index => $code)
                    <tr><td>{{ $index + 1 }}</td><td>{{ $code }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="note">
        احتفظ بهذا المستند في مكان آمن. الأكواد المطبوعة تُستخدم مرة واحدة فقط ولا يمكن إعادة إصدارها من قاعدة البيانات.
    </div>
    <div class="stamp">توقيع الجهة المُصدِرة: ____________________</div>
</body>
</html>
