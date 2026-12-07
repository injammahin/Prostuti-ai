@extends('emails.layout')

@section('title', $heading)
@section('preheader', \Illuminate\Support\Str::limit($paragraphs[0] ?? '', 110))

@section('content')
    <h1 style="margin:0 0 14px;font-size:22px;line-height:1.35;font-weight:800;">{{ $heading }}</h1>

    @foreach ($paragraphs as $paragraph)
        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#475569;">{!! nl2br(e($paragraph)) !!}</p>
    @endforeach

    @if ($buttonText && $buttonUrl)
        <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:10px;">
            <tr>
                <td style="background:#1b63a8;border-radius:999px;">
                    <a href="{{ $buttonUrl }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-weight:700;font-size:15px;text-decoration:none;">{{ $buttonText }}</a>
                </td>
            </tr>
        </table>
    @endif

    <p style="margin:28px 0 0;font-size:12px;line-height:1.6;color:#94a3b8;">
        আর এমন ইমেইল পেতে না চাইলে <a href="{{ $unsubscribeUrl }}" style="color:#94a3b8;">এখানে ক্লিক করুন</a>।
    </p>
@endsection
