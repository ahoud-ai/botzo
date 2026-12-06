@php
    $steps = [
        ['افتح لوحة بوت زو', 'من لوحة تحكم سلة: التطبيقات ثم التطبيقات المثبتة ثم بوت زو.'],
        ['اكتب سياسة الاسترجاع', 'موتشي يجاوب عملاءك عنها بالنص الذي تكتبه أنت.'],
        ['خصّص شكل موتشي', 'الاسم والجملة الترحيبية واللون ومكانه في المتجر.'],
        ['جرّبه في متجرك', 'اسأل موتشي عن منتج، وشاهد كيف يرد ويضيفه للسلة.'],
    ];
    $features = [
        ['يرد بلهجة عميلك', 'ليلًا ونهارًا وبدون انتظار'],
        ['يقترح منتجاتك', 'بالصورة والسعر ويضيفها للسلة'],
        ['يجاوب عن الطلب', 'الشحن والاسترجاع وحالة الطلب'],
    ];
    $font = "'IBM Plex Sans Arabic','Segoe UI',Tahoma,Arial,sans-serif";
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>أهلًا بك في بوت زو</title>
</head>
<body style="margin:0;padding:0;background:#EEF2F7;">
    <div style="display:none;max-height:0;overflow:hidden;">تم تثبيت بوت زو في {{ $storeName }}. أربع خطوات وتبدأ مع موتشي.</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#EEF2F7" style="background:#EEF2F7;">
        <tr>
            <td align="center" style="padding:32px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;font-family:{!! $font !!};color:#0F172A;" dir="rtl">

                    {{-- Brand bar --}}
                    <tr>
                        <td style="padding:0 4px 16px;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="vertical-align:middle;"><img src="{{ $logoUrl }}" width="36" height="36" alt="بوت زو" style="display:block;border-radius:10px;"></td>
                                    <td style="vertical-align:middle;padding-right:10px;font-size:18px;font-weight:bold;color:#0B1220;">بوت زو</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Hero --}}
                    <tr>
                        <td bgcolor="#0B1220" style="background:#0B1220;background-image:linear-gradient(135deg,#0B1220 0%,#16294A 60%,#1E1B4B 100%);border-radius:20px 20px 0 0;padding:40px 32px 36px;">
                            <p style="margin:0 0 12px;font-size:13px;font-weight:bold;letter-spacing:.3px;color:#34D399;">تم التثبيت بنجاح</p>
                            <h1 style="margin:0 0 12px;font-size:26px;line-height:1.5;font-weight:bold;color:#FFFFFF;">أهلًا {{ $storeName }}</h1>
                            <p style="margin:0;font-size:16px;line-height:1.9;color:#CBD5E1;">
                                موتشي، مساعد متجرك الذكي، يعمل الآن في متجرك. يرد على عملائك ويقترح منتجاتك ويساعدهم يكملون الطلب.
                            </p>
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:24px;">
                                <tr>
                                    <td bgcolor="#34D399" style="border-radius:12px;">
                                        <a href="{{ $appsUrl }}" style="display:inline-block;padding:13px 26px;font-size:15px;font-weight:bold;color:#0B1220;text-decoration:none;border-radius:12px;">افتح لوحة تحكم سلة</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td height="4" bgcolor="#34D399" style="height:4px;line-height:4px;font-size:0;background:#34D399;background-image:linear-gradient(90deg,#34D399,#22D3EE,#6366F1);">&nbsp;</td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td bgcolor="#FFFFFF" style="background:#FFFFFF;padding:32px 32px 8px;">
                            <h2 style="margin:0 0 4px;font-size:19px;line-height:1.5;color:#0B1220;">ابدأ في أربع خطوات</h2>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.8;color:#64748B;">تأخذ منك دقائق، وبعدها موتشي يكمل الشغل.</p>

                            @foreach ($steps as $i => [$title, $text])
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:12px;border:1px solid #E2E8F0;border-radius:14px;">
                                    <tr>
                                        <td width="56" align="center" style="padding:16px 0;vertical-align:top;">
                                            <div style="width:32px;height:32px;line-height:32px;border-radius:10px;background:#ECFDF5;color:#047857;font-size:15px;font-weight:bold;text-align:center;">{{ $i + 1 }}</div>
                                        </td>
                                        <td style="padding:16px 0 16px 16px;vertical-align:top;">
                                            <p style="margin:0 0 2px;font-size:15px;font-weight:bold;color:#0F172A;">{{ $title }}</p>
                                            <p style="margin:0;font-size:14px;line-height:1.7;color:#64748B;">{{ $text }}</p>
                                        </td>
                                    </tr>
                                </table>
                            @endforeach

                            @if ($storeUrl)
                                <p style="margin:8px 0 0;font-size:14px;line-height:1.8;color:#334155;">
                                    جاهز تجرّب؟
                                    <a href="{{ $storeUrl }}" style="color:#4F46E5;font-weight:bold;text-decoration:none;">افتح متجرك واسأل موتشي</a>
                                </p>
                            @endif
                        </td>
                    </tr>

                    {{-- What Mochi does --}}
                    <tr>
                        <td bgcolor="#FFFFFF" style="background:#FFFFFF;padding:24px 24px 8px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#F8FAFC" style="background:#F8FAFC;border-radius:16px;">
                                <tr>
                                    @foreach ($features as [$title, $text])
                                        <td width="33%" align="center" style="padding:20px 8px;vertical-align:top;">
                                            <p style="margin:0 0 4px;font-size:14px;font-weight:bold;color:#0B1220;">{{ $title }}</p>
                                            <p style="margin:0;font-size:12px;line-height:1.6;color:#64748B;">{{ $text }}</p>
                                        </td>
                                    @endforeach
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Support --}}
                    <tr>
                        <td bgcolor="#FFFFFF" style="background:#FFFFFF;border-radius:0 0 20px 20px;padding:24px 32px 32px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #E2E8F0;">
                                <tr>
                                    <td style="padding-top:20px;font-size:14px;line-height:1.8;color:#334155;">
                                        عندك سؤال أو تحتاج مساعدة؟ راسلنا على
                                        <a href="mailto:{{ $supportEmail }}" style="color:#4F46E5;font-weight:bold;text-decoration:none;"><span dir="ltr">{{ $supportEmail }}</span></a>
                                        ونرد عليك بأسرع وقت.
                                        <br>
                                        <span style="color:#64748B;">فريق بوت زو</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td align="center" style="padding:20px 16px 0;font-size:12px;line-height:1.8;color:#94A3B8;">
                            وصلك هذا البريد لأنك ثبّت تطبيق بوت زو في متجرك على سلة.
                            <br>
                            <a href="https://botzo.sa" style="color:#64748B;text-decoration:none;" dir="ltr">botzo.sa</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
