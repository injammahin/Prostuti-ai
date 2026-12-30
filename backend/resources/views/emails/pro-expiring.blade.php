@extends('emails.layout')

@section('title', 'Pro শেষ হতে ৩ দিন বাকি')
@section('preheader', "আপনার Pro {$until} তারিখে শেষ হবে।")

@section('content')
    <h1 style="margin:0 0 8px;font-size:21px;font-weight:800;">আপনার Pro শেষ হতে আর ৩ দিন বাকি</h1>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.7;color:#475569;">
        প্রিয় {{ \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name }}, আপনার bd3schools Pro <strong style="color:#0f172a;">{{ $until }}</strong> তারিখে শেষ হবে। প্রস্তুতি যেন না থামে, তাই এখনই মেয়াদ বাড়িয়ে নিন। একবার পেমেন্ট করলে ৫২তম বিসিএস শেষ পর্যন্ত Pro থাকবে, আর কোনো পেমেন্ট লাগবে না।
    </p>
    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px 18px;margin-bottom:20px;font-size:14px;line-height:1.8;color:#334155;">
        ✓ সব ১০৩টি টার্গেট টপিক ও গুরুত্ব চিহ্নিত নোট<br>
        ✓ টাইমার ও নেগেটিভ মার্কিংসহ বিষয়ভিত্তিক পরীক্ষা<br>
        ✓ অন্য অপশন কেন ভুল ও মনে রাখার সহজ কৌশল
    </div>
    <table role="presentation" cellpadding="0" cellspacing="0">
        <tr>
            <td style="background:#1b63a8;border-radius:999px;">
                <a href="{{ $renewUrl }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-weight:700;font-size:15px;text-decoration:none;">মাত্র ৳{{ $price }}-এ মেয়াদ বাড়ান →</a>
            </td>
        </tr>
    </table>
    <p style="margin:20px 0 0;font-size:13px;line-height:1.6;color:#64748b;">প্রশ্ন থাকলে লিখুন: <a href="mailto:{{ config('mail.support') }}" style="color:#1b63a8;">{{ config('mail.support') }}</a></p>
@endsection
