@extends('emails.layout')

@section('content')
    <p style="font-size: 14px; line-height: 1.6; color: #0F172A; margin: 0 0 12px;">
        {{ $body }}
    </p>
    <p style="font-size: 13px; color: #475569; margin: 0;">
        Mohon simpan kode reservasi Anda dan pantau status persetujuan secara berkala melalui halaman detail reservasi.
    </p>
@endsection
