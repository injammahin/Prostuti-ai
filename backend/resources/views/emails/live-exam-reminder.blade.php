@extends('emails.layout')

@section('title', 'Live Exam Starts in 1 Hour')
@section('preheader', "{$exam->title} starts in 1 hour ({$startsDhaka}).")

@section('content')
    <h1 style="margin:0 0 8px;font-size:22px;font-weight:800;">
        Starting in 1 hour, {{ \Illuminate\Support\Str::before($registration->name, ' ') }}!
    </h1>
    <p style="margin:0 0 18px;font-size:15px;line-height:1.6;color:#475569;">
        Get ready — <strong>{{ $exam->title }}</strong> begins at <strong>{{ $startsDhaka }}</strong>.
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:10px;">
        <tr>
            <td style="background:#1b63a8;border-radius:999px;">
                <a href="{{ $examUrl }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-weight:700;font-size:15px;text-decoration:none;">Go to Exam Room →</a>
            </td>
        </tr>
    </table>

    <p style="margin:22px 0 0;font-size:13px;line-height:1.6;color:#64748b;">
        Tip: Open the exam link a few minutes early so you can start right on time.
    </p>
@endsection
