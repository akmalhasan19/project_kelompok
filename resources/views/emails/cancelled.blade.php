@extends('emails.layout')

@section('content')
    <p style="font-size: 14px; line-height: 1.6; color: #475569; font-weight: 600; margin: 0 0 12px;">
        Reservasi Anda telah dibatalkan dan slot waktu telah dilepaskan kembali.
    </p>
    <p style="font-size: 14px; line-height: 1.6; color: #0F172A; margin: 0;">
        {{ $body }}
    </p>
@endsection
