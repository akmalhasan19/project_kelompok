<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Alamat Email CampusSpace</title>
</head>
<body style="margin: 0; padding: 0; background: #F1F5F9;">
    <div style="display: none; max-height: 0; overflow: hidden; opacity: 0;">
        Konfirmasikan alamat email Anda untuk mengaktifkan akun CampusSpace.
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background: #F1F5F9; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 560px; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px;">
                    <tr>
                        <td style="padding: 28px 32px 20px; border-bottom: 1px solid #E2E8F0;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" valign="middle" style="width: 36px; height: 36px; background: #1D4ED8; border-radius: 10px; text-align: center;">
                                        <img src="{{ isset($message) ? $message->embed(public_path('favicon.png')) : asset('favicon.png') }}" alt="Logo CampusSpace" width="22" height="22" style="display: block; margin: 0 auto; border: 0;">
                                    </td>
                                    <td style="padding-left: 12px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 18px; font-weight: 700; color: #0F172A;">
                                        Campus<span style="color: #1D4ED8;">Space</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 28px 32px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                            <h1 style="margin: 0 0 16px; font-size: 21px; line-height: 1.35; color: #0F172A;">
                                Verifikasi Alamat Email Anda
                            </h1>
                            <p style="margin: 0 0 12px; font-size: 14px; line-height: 1.65; color: #0F172A;">
                                Yth. {{ $recipientName }},
                            </p>
                            <p style="margin: 0; font-size: 14px; line-height: 1.65; color: #475569;">
                                Terima kasih telah melakukan pendaftaran pada layanan CampusSpace. Untuk mengaktifkan akun serta memperoleh akses pemesanan ruangan dan meja kantin kampus, silakan melakukan konfirmasi alamat email Anda melalui tombol di bawah ini.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 28px 32px 0;" align="center">
                            <a href="{{ $verificationUrl }}" style="display: inline-block; background: #1D4ED8; color: #FFFFFF; text-decoration: none; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 14px; font-weight: 600; padding: 14px 32px; border-radius: 10px;">
                                Verifikasi Alamat Email
                            </a>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 24px 32px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px;">
                                <tr>
                                    <td style="padding: 12px 16px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 12px; color: #64748B;">
                                        Alamat Email Terdaftar
                                        <div style="margin-top: 3px; font-size: 14px; font-weight: 600; color: #0F172A;">
                                            {{ $recipientEmail }}
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 16px 32px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background: #EFF6FF; border-left: 3px solid #1D4ED8; border-radius: 6px;">
                                <tr>
                                    <td style="padding: 10px 14px; font-size: 12px; line-height: 1.6; color: #1E3A8A;">
                                        Tautan verifikasi ini berlaku selama <strong>{{ $expiresInMinutes }} menit</strong> dan hanya dapat digunakan satu kali. Apabila tautan telah kedaluwarsa, Anda dapat mengajukan pengiriman ulang melalui halaman verifikasi di aplikasi.
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 24px 32px 32px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                            <hr style="border: none; border-top: 1px solid #E2E8F0; margin: 0 0 16px;">

                            <p style="margin: 0 0 6px; font-size: 12px; line-height: 1.6; color: #64748B;">
                                Apabila tombol di atas tidak berfungsi, silakan salin dan tempel tautan berikut pada peramban Anda:
                            </p>
                            <p style="margin: 0 0 16px; font-size: 12px; line-height: 1.6; color: #1D4ED8; word-break: break-all;">
                                {{ $verificationUrl }}
                            </p>

                            <p style="margin: 0; font-size: 12px; line-height: 1.6; color: #64748B;">
                                Apabila Anda tidak merasa melakukan pendaftaran pada CampusSpace, harap abaikan email ini. Tidak ada akun yang akan diaktifkan tanpa proses verifikasi.
                            </p>
                        </td>
                    </tr>
                </table>

                <p style="max-width: 560px; margin: 16px auto 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 11px; line-height: 1.6; color: #94A3B8; text-align: center;">
                    Email ini dikirim secara otomatis oleh sistem CampusSpace. Mohon tidak membalas email ini.<br>
                    &copy; {{ date('Y') }} CampusSpace
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
