<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'CampusSpace' }}</title>
</head>
<body style="margin: 0; padding: 0; background: #F1F5F9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #0F172A;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background: #F1F5F9; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px;">
                    <tr>
                        <td style="padding: 24px 28px 18px; border-bottom: 1px solid #E2E8F0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td>
                                        <table role="presentation" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td align="center" valign="middle" style="width: 36px; height: 36px; background: #1D4ED8; border-radius: 10px; text-align: center;">
                                                    <img src="{{ isset($message) ? $message->embed(public_path('favicon.png')) : asset('favicon.png') }}" alt="Logo CampusSpace" width="22" height="22" style="display: block; margin: 0 auto; border: 0;">
                                                </td>
                                                <td style="padding-left: 12px; font-size: 18px; font-weight: 700; color: #0F172A;">
                                                    Campus<span style="color: #1D4ED8;">Space</span>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td align="right" valign="middle" style="font-size: 11px; font-weight: 700; color: #1D4ED8; text-transform: uppercase; letter-spacing: 0.05em;">
                                        Notifikasi Reservasi
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 24px 28px 28px;">
                            <h1 style="font-size: 20px; line-height: 1.35; margin: 0 0 14px; color: #0F172A;">
                                {{ $title }}
                            </h1>
                            <p style="font-size: 14px; line-height: 1.65; color: #0F172A; margin: 0 0 14px;">
                                Yth. {{ $recipientName }},
                            </p>

                            @yield('content')

                            @if (! empty($reservationCode))
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; margin: 18px 0 0; font-size: 14px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px;">
                                    <tr>
                                        <td style="padding: 10px 14px; color: #475569;">Kode Reservasi</td>
                                        <td style="padding: 10px 14px; font-weight: 700; color: #0F172A; text-align: right;">{{ $reservationCode }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 10px 14px; color: #475569; border-top: 1px solid #E2E8F0;">Fasilitas / Meja</td>
                                        <td style="padding: 10px 14px; font-weight: 600; color: #0F172A; text-align: right; border-top: 1px solid #E2E8F0;">{{ $resourceName }}</td>
                                    </tr>
                                    @if (! empty($scheduleLocal))
                                        <tr>
                                            <td style="padding: 10px 14px; color: #475569; border-top: 1px solid #E2E8F0;">Jadwal (WIB)</td>
                                            <td style="padding: 10px 14px; font-weight: 600; color: #0F172A; text-align: right; border-top: 1px solid #E2E8F0;">{{ $scheduleLocal }}</td>
                                        </tr>
                                    @endif
                                    @if (! empty($statusLabel))
                                        <tr>
                                            <td style="padding: 10px 14px; color: #475569; border-top: 1px solid #E2E8F0;">Status</td>
                                            <td style="padding: 10px 14px; font-weight: 700; color: #0F172A; text-align: right; border-top: 1px solid #E2E8F0;">{{ $statusLabel }}</td>
                                        </tr>
                                    @endif
                                </table>
                            @endif

                            <p style="margin: 22px 0 0;">
                                <a href="{{ $detailUrl }}" style="display: inline-block; background: #1D4ED8; color: #FFFFFF; text-decoration: none; font-size: 14px; font-weight: 600; padding: 11px 22px; border-radius: 8px;">
                                    Lihat Detail Reservasi
                                </a>
                            </p>

                            <hr style="border: none; border-top: 1px solid #E2E8F0; margin: 24px 0 14px;">
                            <p style="font-size: 12px; line-height: 1.6; color: #64748B; margin: 0;">
                                Zona waktu acuan: Asia/Jakarta (WIB). Email ini dikirim secara otomatis oleh sistem CampusSpace; mohon tidak membalas email ini.
                            </p>
                        </td>
                    </tr>
                </table>

                <p style="max-width: 600px; margin: 16px auto 0; font-size: 11px; line-height: 1.6; color: #94A3B8; text-align: center;">
                    &copy; {{ date('Y') }} CampusSpace
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
