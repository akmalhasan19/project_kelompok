@extends('emails.layout')

@section('content')
    <p style="font-size: 14px; line-height: 1.6; color: #B91C1C; font-weight: 600; margin: 0 0 12px;">
        Mohon maaf, permohonan reservasi Anda belum dapat disetujui.
    </p>
    <p style="font-size: 14px; line-height: 1.6; color: #0F172A; margin: 0;">
        {{ $body }}
    </p>
@endsection
