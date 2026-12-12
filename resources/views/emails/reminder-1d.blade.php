@extends('emails.layout')

@section('content')
    <p style="font-size: 14px; line-height: 1.6; color: #1D4ED8; font-weight: 600; margin: 0 0 12px;">
        Sebagai pengingat, jadwal reservasi Anda akan dimulai dalam 1 hari.
    </p>

    <table style="width: 100%; border-collapse: collapse; margin: 0 0 16px; font-size: 14px; border-left: 4px solid #1D4ED8; background: #EFF6FF;">
        <tr>
            <td style="padding: 6px 12px; color: #475569; width: 45%;">Kode Reservasi</td>
            <td style="padding: 6px 12px; font-weight: 700; text-align: right;">{{ $reservationCode }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 12px; color: #475569;">Resource</td>
            <td style="padding: 6px 12px; font-weight: 600; text-align: right;">{{ $resourceName }}</td>
        </tr>
        @if (! empty($scheduleLocal))
            <tr>
                <td style="padding: 6px 12px; color: #475569;">Jadwal (WIB)</td>
                <td style="padding: 6px 12px; font-weight: 600; text-align: right;">{{ $scheduleLocal }}</td>
            </tr>
        @endif
        @if (! empty($locationName))
            <tr>
                <td style="padding: 6px 12px; color: #475569;">Lokasi</td>
                <td style="padding: 6px 12px; font-weight: 600; text-align: right;">{{ $locationName }}</td>
            </tr>
        @endif
        @if (! empty($purpose))
            <tr>
                <td style="padding: 6px 12px; color: #475569;">Tujuan</td>
                <td style="padding: 6px 12px; font-weight: 600; text-align: right;">{{ $purpose }}</td>
            </tr>
        @endif
    </table>

    <p style="font-size: 14px; line-height: 1.6; color: #0F172A; margin: 0;">
        {{ $body }}
    </p>
@endsection
