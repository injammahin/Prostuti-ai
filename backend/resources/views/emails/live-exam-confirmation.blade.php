@extends('emails.layout')

@section('title', 'Live Exam Registration Confirmed')
@section('preheader', "You're registered for {$exam->title} on {$startsDhaka}.")

@section('content')
    <h1 style="margin:0 0 8px;font-size:22px;font-weight:800;">
        You're registered, {{ \Illuminate\Support\Str::before($registration->name, ' ') }}!
    </h1>
    <p style="margin:0 0 18px;font-size:15px;line-height:1.6;color:#475569;">
        Your seat is confirmed for the upcoming national live exam on bd3schools:
    </p>

    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px 18px;margin-bottom:20px;">
        <p style="margin:0 0 6px;font-size:17px;font-weight:700;color:#0f172a;">{{ $exam->title }}</p>
        <p style="margin:0 0 4px;font-size:14px;color:#334155;"><strong>Date &amp; Time:</strong> {{ $startsDhaka }}</p>
        @if ($exam->modelTest)
            <p style="margin:0;font-size:14px;color:#334155;">
                <strong>Format:</strong> {{ $exam->modelTest->total_questions }} questions · {{ (int) $exam->modelTest->total_marks }} marks · {{ $exam->modelTest->duration_minutes }} minutes
            </p>
        @endif
    </div>

    @if (filled($exam->custom_email_body))
        <div style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#334155;white-space:pre-line;">{{ $exam->custom_email_body }}</div>
    @endif

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:8px;">
        <tr>
            <td style="background:#1b63a8;border-radius:999px;">
                <a href="{{ $examUrl }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-weight:700;font-size:15px;text-decoration:none;">Open Live Exam Page →</a>
            </td>
        </tr>
    </table>

    <p style="margin:22px 0 0;font-size:13px;line-height:1.6;color:#64748b;">
        We will send you a reminder email 1 hour before the exam starts, and your national rank 30 minutes after the exam ends.
    </p>
@endsection
