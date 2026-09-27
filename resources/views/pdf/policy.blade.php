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
        </body>

        </html>