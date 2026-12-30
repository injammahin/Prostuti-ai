@extends('emails.layout')

@section('title', 'আপনার Pro এখনো বাকি')
@section('preheader', "মাত্র ৳{$price}-এ {$days} দিনের Pro, সাধারণত ৫ মিনিটের মধ্যে চালু হয়।")

@section('content')
    <h1 style="margin:0 0 8px;font-size:21px;font-weight:800;">আপনার Pro এখনো বাকি</h1>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.7;color:#475569;">
        প্রিয় {{ \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name }}, আপনি bd3schools Pro পেজ দেখেছিলেন, কিন্তু পেমেন্ট শেষ হয়নি। মাত্র <strong style="color:#0f172a;">৳{{ $price }}</strong>-এ {{ $days }} দিনের Pro চালু করতে ৩টি ধাপ:
    </p>
    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px 18px;margin-bottom:20px;font-size:14px;line-height:1.9;color:#334155;">
        ১. bKash অ্যাপে <strong>Send Money</strong> করুন: <strong>{{ $number }}</strong> নম্বরে ৳{{ $price }}<br>
        ২. bKash-এর মেসেজ থেকে <strong>TrxID</strong> কপি করুন<br>
        ৩. Pro পেজে TrxID পেস্ট করে জমা দিন। সাধারণত ৫ মিনিটের মধ্যে Pro চালু হয়।
    </div>
    <table role="presentation" cellpadding="0" cellspacing="0">
        <tr>
            <td style="background:#e2136e;border-radius:999px;">
                <a href="{{ $proUrl }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-weight:700;font-size:15px;text-decoration:none;">Pro চালু করুন →</a>
            </td>
        </tr>
    </table>
    <p style="margin:20px 0 0;font-size:13px;line-height:1.6;color:#64748b;">
        প্রশ্ন থাকলে
        @if ($whatsappUrl)
            <a href="{{ $whatsappUrl }}" style="color:#1b63a8;">WhatsApp করুন</a> বা
        @endif
        লিখুন: <a href="mailto:{{ config('mail.support') }}" style="color:#1b63a8;">{{ config('mail.support') }}</a>
    </p>
@endsection
