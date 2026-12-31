@php
    $b = fn ($n) => \App\Services\Bangla::digits($n);
    $name = \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name;
    $change = $r['answered'] - $r['before'];
@endphp
@extends('emails.layout')

@section('title', 'সাপ্তাহিক প্রস্তুতি রিপোর্ট')
@section('preheader', "এই সপ্তাহে {$b($r['answered'])}টি প্রশ্ন" . ($r['accuracy'] !== null ? ", সঠিক {$b($r['accuracy'])}%" : '') . '। আগামী সপ্তাহের পরিকল্পনা ভেতরে।')

@section('content')
    <h1 style="margin:0 0 6px;font-size:21px;font-weight:800;">{{ $name }}, আপনার সাপ্তাহিক রিপোর্ট</h1>
    <p style="margin:0 0 18px;font-size:14px;line-height:1.7;color:#64748b;">গত ৭ দিনের প্রস্তুতি@if ($r['days_to_prelim']) · প্রিলিমিনারি আর আনুমানিক <strong style="color:#0f172a;">{{ $b($r['days_to_prelim']) }} দিন</strong>@endif</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:18px;">
        <tr>
            @foreach ([[$b($r['answered']), 'প্রশ্ন অনুশীলন'], [$r['accuracy'] !== null ? $b($r['accuracy']).'%' : '—', 'সঠিক উত্তর'], [$b($r['days']).'/৭', 'দিন পড়েছেন']] as [$value, $label])
                <td width="33%" style="padding:4px;">
                    <div style="background:#eef2ff;border-radius:12px;padding:12px 6px;text-align:center;">
                        <div style="font-size:22px;font-weight:800;color:#4338ca;">{{ $value }}</div>
                        <div style="font-size:12px;color:#475569;">{{ $label }}</div>
                    </div>
                </td>
            @endforeach
        </tr>
    </table>

    <p style="margin:0 0 18px;font-size:14px;line-height:1.7;color:#334155;">
        @if ($r['answered'] === 0)
            এই সপ্তাহে কোনো প্রশ্ন অনুশীলন হয়নি। চিন্তা নেই, আজ থেকেই আবার শুরু করুন; দিনে অল্প অল্প করলেও অনেক এগোবেন।
        @elseif ($change > 0)
            আগের সপ্তাহের চেয়ে <strong>{{ $b($change) }}টি প্রশ্ন বেশি</strong> করেছেন। দারুণ!
        @elseif ($change < 0)
            আগের সপ্তাহে {{ $b($r['before']) }}টি প্রশ্ন করেছিলেন। এই সপ্তাহে একটু কম হয়েছে, আগামী সপ্তাহে আবার গতি বাড়ান।
        @else
            আগের সপ্তাহের মতোই নিয়মিত আছেন। চালিয়ে যান!
        @endif
        @if ($r['score'])
            <br>এখনকার উত্তরের ভিত্তিতে প্রিলিতে আনুমানিক নম্বর: <strong>{{ $b($r['score']['score']) }}/{{ $b($r['score']['max']) }}</strong>।
        @endif
    </p>

    @if (count($r['weak']))
        <p style="margin:0 0 8px;font-size:15px;font-weight:800;color:#0f172a;">যে টপিকে বেশি ভুল হচ্ছে</p>
        <div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:12px;padding:10px 16px;margin-bottom:18px;font-size:14px;line-height:1.9;color:#334155;">
            @foreach ($r['weak'] as $topic)
                • <a href="{{ $appUrl.$topic['url'] }}" style="color:#1e40af;font-weight:700;text-decoration:none;">{{ $topic['name'] }}</a> ({{ $topic['subject'] }}) — সঠিক {{ $b($topic['accuracy']) }}%<br>
            @endforeach
        </div>
    @endif

    <p style="margin:0 0 8px;font-size:15px;font-weight:800;color:#0f172a;">আগামী সপ্তাহের পরিকল্পনা</p>
    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:12px 16px;margin-bottom:20px;font-size:14px;line-height:1.9;color:#334155;">
        ১. প্রতিদিন অন্তত <strong>{{ $b($r['goal']) }}টি প্রশ্ন</strong> অনুশীলন করুন@if ($r['streak']) (এখনকার টানা {{ $b($r['streak']) }} দিন ধরে রাখুন)@endif।<br>
        @if (count($r['weak']))
            ২. প্রথমে <strong>{{ $r['weak'][0]['name'] }}</strong>@if (isset($r['weak'][1])) ও <strong>{{ $r['weak'][1]['name'] }}</strong>@endif টপিক আবার পড়ে প্র্যাকটিস করুন।<br>
        @else
            ২. বিসিএস টার্গেটে যে টপিকগুলো এখনো শেষ হয়নি, সেখান থেকে ২টি শেষ করুন।<br>
        @endif
        ৩. শুক্রবার রাত ৮টায় সাপ্তাহিক লাইভ মডেল টেস্টে অংশ নিন।<br>
        ৪. প্রতিদিনের পড়ার পরিকল্পনা মেনে চলুন।
    </div>

    <table role="presentation" cellpadding="0" cellspacing="0">
        <tr>
            <td style="background:#4f46e5;border-radius:999px;">
                <a href="{{ $appUrl }}/app/bcs-target/plan" style="display:inline-block;padding:13px 28px;color:#ffffff;font-weight:700;font-size:15px;text-decoration:none;">আজকের পড়া শুরু করুন →</a>
            </td>
        </tr>
    </table>

    <p style="margin:28px 0 0;font-size:12px;line-height:1.6;color:#94a3b8;">
        প্রতি শনিবার Pro সদস্যদের এই রিপোর্ট পাঠানো হয়। আর পেতে না চাইলে <a href="{{ $unsubscribeUrl }}" style="color:#94a3b8;">এখানে ক্লিক করুন</a>।
    </p>
@endsection
