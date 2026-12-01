<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'CampusSpace' }}</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #F8FAFC; color: #0F172A; margin: 0; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 24px;">
        <p style="font-size: 12px; font-weight: 700; color: #1D4ED8; text-transform: uppercase; letter-spacing: 0.05em; margin: 0 0 8px;">
            CampusSpace · Notifikasi Reservasi
        </p>
        <h1 style="font-size: 20px; margin: 0 0 12px; color: #0F172A;">{{ $title }}</h1>
        <p style="font-size: 14px; color: #475569; margin: 0 0 16px;">Halo {{ $recipientName }},</p>

        @yield('content')

        @if (! empty($reservationCode))
            <table style="width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 14px; background: #F8FAFC; border-radius: 8px;">
                <tr>
                    <td style="padding: 8px 12px; color: #475569;">Kode Reservasi</td>
                    <td style="padding: 8px 12px; font-weight: 700; text-align: right;">{{ $reservationCode }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; color: #475569;">Resource</td>
                    <td style="padding: 8px 12px; font-weight: 600; text-align: right;">{{ $resourceName }}</td>
                </tr>
                @if (! empty($scheduleLocal))
                    <tr>
                        <td style="padding: 8px 12px; color: #475569;">Jadwal (WIB)</td>
                        <td style="padding: 8px 12px; font-weight: 600; text-align: right;">{{ $scheduleLocal }}</td>
                    </tr>
                @endif
                @if (! empty($statusLabel))
                    <tr>
                        <td style="padding: 8px 12px; color: #475569;">Status</td>
                        <td style="padding: 8px 12px; font-weight: 700; text-align: right;">{{ $statusLabel }}</td>
                    </tr>
                @endif
            </table>
        @endif

        <p style="margin: 20px 0 0;">
            <a href="{{ $detailUrl }}" style="display: inline-block; background: #1D4ED8; color: #FFFFFF; text-decoration: none; font-size: 14px; font-weight: 600; padding: 10px 18px; border-radius: 8px;">
                Lihat Detail Reservasi
            </a>
        </p>

        <hr style="border: none; border-top: 1px solid #E2E8F0; margin: 24px 0 12px;">
        <p style="font-size: 12px; color: #475569; margin: 0;">
            Zona waktu acuan: Asia/Jakarta (WIB). Email ini dikirim otomatis oleh sistem CampusSpace.
        </p>
    </div>
</body>
</html>
