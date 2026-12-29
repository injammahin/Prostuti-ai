@extends('emails.layout')

@section('title', 'Pro-এর মেয়াদ শেষ')
@section('preheader', 'আপনার Pro-এর মেয়াদ শেষ হয়েছে। ফ্রি সুবিধাগুলো চালু আছে।')

@section('content')
    <h1 style="margin:0 0 8px;font-size:21px;font-weight:800;">আপনার Pro-এর মেয়াদ শেষ হয়েছে</h1>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.7;color:#475569;">
        প্রিয় {{ \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name }}, আপনার bd3schools Pro {{ $until }} তারিখে শেষ হয়েছে। চিন্তা নেই: প্রশ্ন ব্যাংক, বিগত বিসিএস প্রশ্ন, ডেইলি কুইজ, মডেল টেস্ট ও প্রতিটি বিষয়ের প্রথম ৩টি টার্গেট টপিক আগের মতোই ফ্রি।
    </p>
    <p style="margin:0 0 20px;font-size:15px;line-height:1.7;color:#475569;">
        সব টপিক, বিষয়ভিত্তিক পরীক্ষা ও প্রিমিয়াম ব্যাখ্যা আবার পেতে মাত্র ৳{{ $price }}-এ Pro নিন।
    </p>
    <table role="presentation" cellpadding="0" cellspacing="0">
        <tr>
            <td style="background:#1b63a8;border-radius:999px;">
                <a href="{{ $renewUrl }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-weight:700;font-size:15px;text-decoration:none;">আবার Pro চালু করুন →</a>
            </td>
        </tr>
    </table>
    <p style="margin:20px 0 0;font-size:13px;line-height:1.6;color:#64748b;">প্রশ্ন থাকলে লিখুন: <a href="mailto:{{ config('mail.support') }}" style="color:#1b63a8;">{{ config('mail.support') }}</a></p>
@endsection
