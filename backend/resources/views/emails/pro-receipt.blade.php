<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Invoice {{ $invoice }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f4f4;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#111111;">
    <span style="display:none;max-height:0;overflow:hidden;opacity:0;">আপনার Pro চালু হয়েছে। ইনভয়েস {{ $invoice }}।</span>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f4;padding:28px 10px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
                    <tr>
                        <td style="padding:0 4px 16px;font-size:15px;line-height:1.6;color:#111111;">
                            <strong>প্রিয় {{ \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name }},</strong><br>
                            ধন্যবাদ! আপনার bd3schools Pro চালু হয়েছে। এখন ৫২তম বিসিএস টার্গেটের সব টপিক, বিষয়ভিত্তিক পরীক্ষা ও প্রিমিয়াম ব্যাখ্যা ব্যবহার করতে পারবেন। নিচে আপনার ইনভয়েস দেওয়া হলো।
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#ffffff;border:2px solid #111111;padding:0;">
                            {{-- Header: logo and INVOICE --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-bottom:2px solid #111111;">
                                <tr>
                                    <td style="padding:22px 24px;">
                                        <table role="presentation" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td style="width:44px;"><img src="{{ asset('logo-mark.png') }}" width="44" height="44" alt="bd3schools" style="display:block;border:0;border-radius:10px;filter:grayscale(100%);"></td>
                                                <td style="padding-left:12px;">
                                                    <div style="font-size:21px;font-weight:800;letter-spacing:-0.02em;line-height:1;color:#111111;">bd3schools</div>
                                                    <div style="font-size:11px;color:#555555;padding-top:4px;">বিসিএস ও সরকারি চাকরি একাডেমি · bd3schools.com</div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td align="right" style="padding:22px 24px;">
                                        <div style="font-size:24px;font-weight:800;letter-spacing:0.18em;color:#111111;">INVOICE</div>
                                        <div style="font-size:12px;color:#555555;padding-top:4px;font-family:'Courier New',monospace;">{{ $invoice }}</div>
                                    </td>
                                </tr>
                            </table>

                            {{-- Billed to / details --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td valign="top" style="padding:18px 24px;font-size:13px;line-height:1.7;color:#111111;width:50%;">
                                        <div style="font-size:11px;font-weight:700;letter-spacing:0.12em;color:#555555;">BILLED TO</div>
                                        <strong>{{ $user->name }}</strong><br>
                                        {{ $user->email }}
                                        @if ($payment->sender)<br>bKash: {{ $payment->sender }}@endif
                                    </td>
                                    <td valign="top" align="right" style="padding:18px 24px;font-size:13px;line-height:1.7;color:#111111;">
                                        <div style="font-size:11px;font-weight:700;letter-spacing:0.12em;color:#555555;">DETAILS</div>
                                        Date: {{ $paidAt }}<br>
                                        Method: bKash<br>
                                        TrxID: <span style="font-family:'Courier New',monospace;">{{ $payment->trx_id }}</span>
                                    </td>
                                </tr>
                            </table>

                            {{-- Items --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
                                <tr>
                                    <td style="padding:10px 24px;border-top:2px solid #111111;border-bottom:1px solid #111111;font-size:11px;font-weight:700;letter-spacing:0.12em;color:#111111;">DESCRIPTION</td>
                                    <td align="right" style="padding:10px 24px;border-top:2px solid #111111;border-bottom:1px solid #111111;font-size:11px;font-weight:700;letter-spacing:0.12em;color:#111111;">AMOUNT</td>
                                </tr>
                                <tr>
                                    <td style="padding:14px 24px;border-bottom:1px solid #dddddd;font-size:14px;line-height:1.6;color:#111111;">
                                        <strong>bd3schools Pro — @if ($toCourseEnd) 52nd BCS full course, until the 52nd BCS ends @elseif ($until) 52nd BCS full course, valid until {{ $until }} @else {{ $payment->days }} days @endif</strong><br>
                                        <span style="font-size:12px;color:#555555;">৫২তম বিশেষ বিসিএস টার্গেট, পূর্ণ প্রিমিয়াম@if ($toCourseEnd) · ৫২তম বিসিএস শেষ পর্যন্ত@elseif ($until) · {{ $from }} – {{ $until }}@endif</span>
                                    </td>
                                    <td align="right" valign="top" style="padding:14px 24px;border-bottom:1px solid #dddddd;font-size:14px;color:#111111;">৳{{ $amount }}</td>
                                </tr>
                                <tr>
                                    <td align="right" style="padding:14px 24px 6px;font-size:13px;color:#555555;">Subtotal</td>
                                    <td align="right" style="padding:14px 24px 6px;font-size:13px;color:#111111;">৳{{ $amount }}</td>
                                </tr>
                                <tr>
                                    <td align="right" style="padding:6px 24px 18px;font-size:16px;font-weight:800;color:#111111;">Total paid</td>
                                    <td align="right" style="padding:6px 24px 18px;font-size:16px;font-weight:800;color:#111111;">৳{{ $amount }}</td>
                                </tr>
                            </table>

                            {{-- Paid stamp and note --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:2px solid #111111;">
                                <tr>
                                    <td style="padding:16px 24px;font-size:12px;line-height:1.6;color:#555555;">
                                        @if ($toCourseEnd) Pro is active until the 52nd BCS ends.@else Pro is active until <strong style="color:#111111;">{{ $until }}</strong>.@endif<br>
                                        Questions? Write to <strong style="color:#111111;">{{ config('mail.support') }}</strong> or reply to this email.
                                    </td>
                                    <td align="right" style="padding:16px 24px;">
                                        <span style="display:inline-block;border:2px solid #111111;padding:6px 14px;font-size:14px;font-weight:800;letter-spacing:0.2em;color:#111111;">PAID</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:20px 0 0;">
                            <a href="{{ $appUrl }}/app/bcs-target" style="display:inline-block;background:#111111;color:#ffffff;padding:13px 28px;font-weight:700;font-size:14px;text-decoration:none;">৫২তম বিসিএস টার্গেট খুলুন →</a>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 8px 0;text-align:center;font-size:11px;line-height:1.6;color:#888888;">
                            bd3schools.com · {{ config('mail.support') }} · This is a computer-generated invoice and needs no signature.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
