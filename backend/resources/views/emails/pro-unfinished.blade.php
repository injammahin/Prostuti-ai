@extends('emails.layout')

@section('title', 'আপনার Pro এখনো বাকি')
@section('preheader', "মাত্র ৳{$price}-এ {$period} Pro, সাধারণত ৫ মিনিটের মধ্যে চালু হয়।")

@section('content')
    <h1 style="margin:0 0 8px;font-size:21px;font-weight:800;">আপনার Pro এখনো বাকি</h1>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.7;color:#475569;">
        প্রিয় {{ \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name }}, আপনি bd3schools Pro পেজ দেখেছিলেন, কিন্তু পেমেন্ট শেষ হয়নি। মাত্র <strong style="color:#0f172a;">৳{{ $price }}</strong>-এ {{ $period }} Pro চালু করতে ৩টি ধাপ:
    </p>
    @if ($deadline)
        <div style="background:#fff1f2;border:1px solid #fecdd3;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:14px;line-height:1.7;color:#9f1239;">
            ⏳ <strong>লঞ্চ অফার {{ $deadline['date'] }} পর্যন্ত, আর মাত্র {{ $deadline['days'] }} দিন।</strong> এরপর Pro-এর দাম ৳{{ $deadline['regular'] }}।
        </div>
    @endif
    <p style="margin:0 0 8px;font-size:15px;font-weight:800;color:#0f172a;">Pro-তে যা পাবেন</p>
    <div style="margin:0 0 18px;font-size:14px;line-height:1.9;color:#334155;">
        ✅ ৫২তম বিশেষ বিসিএসের সব টপিকের নোট ও প্র্যাকটিস<br>
        ✅ বিষয়ভিত্তিক পূর্ণ পরীক্ষা ও Pro মডেল টেস্ট<br>
        ✅ প্রিলি পর্যন্ত দিনভিত্তিক পূর্ণ পড়ার পরিকল্পনা<br>
        ✅ যে প্রশ্ন বারবার আসে, তার পূর্ণ তালিকা<br>
        ✅ লাইভ পরীক্ষার পূর্ণ সমাধান ও সরাসরি অ্যাডমিন সাপোর্ট
    </div>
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
