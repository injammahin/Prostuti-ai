@extends('emails.layout')

@section('title', 'Your Live Exam Result & National Rank')
@section('preheader', "You ranked #{$submission->rank} out of {$totalParticipants} in {$exam->title}.")

@section('content')
    <h1 style="margin:0 0 8px;font-size:22px;font-weight:800;">
        Results are out, {{ \Illuminate\Support\Str::before($submission->name, ' ') }}!
    </h1>
    <p style="margin:0 0 18px;font-size:15px;line-height:1.6;color:#475569;">
        Here is your official result for <strong>{{ $exam->title }}</strong>:
    </p>

    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:18px;margin-bottom:22px;">
        <p style="margin:0 0 6px;font-size:24px;font-weight:800;color:#1b63a8;">
            Rank #{{ number_format((int) $submission->rank) }} <span style="font-size:14px;font-weight:600;color:#64748b;">of {{ number_format($totalParticipants) }}</span>
        </p>
        <p style="margin:0;font-size:14px;color:#334155;">
            <strong>Score:</strong> {{ rtrim(rtrim(number_format((float) $submission->score, 2), '0'), '.') }} ·
            <strong>Correct:</strong> {{ $submission->correct }} ·
            <strong>Wrong:</strong> {{ $submission->wrong }}
        </p>
    </div>

    <table role="presentation" cellpadding="0" cellspacing="0">
        <tr>
            <td style="background:#1b63a8;border-radius:999px;">
                <a href="{{ $rankUrl }}" style="display:inline-block;padding:13px 28px;color:#ffffff;font-weight:700;font-size:15px;text-decoration:none;">View Your Rank →</a>
            </td>
        </tr>
    </table>

    <p style="margin:22px 0 0;font-size:13px;line-height:1.6;color:#64748b;">
        Sign in with Google using this email ({{ $submission->email }}) to view your full leaderboard and download your shareable rank card.
    </p>
@endsection
