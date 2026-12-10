<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi email CampusSpace</title>
</head>
<body style="margin: 0; padding: 0; background: #F1F5F9;">
    <div style="display: none; max-height: 0; overflow: hidden; opacity: 0;">
        Konfirmasi alamat email Anda untuk mulai menggunakan CampusSpace.
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background: #F1F5F9; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 560px; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px;">
                    <tr>
                        <td style="padding: 32px 32px 0;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="width: 36px; height: 36px; background: #1D4ED8; border-radius: 10px; color: #FFFFFF; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 18px; font-weight: 700; text-align: center; line-height: 36px;">
                                        C
                                    </td>
                                    <td style="padding-left: 10px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 18px; font-weight: 700; color: #0F172A;">
                                        Campus<span style="color: #1D4ED8;">Space</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 24px 32px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                            <h1 style="margin: 0 0 16px; font-size: 22px; line-height: 1.3; color: #0F172A;">
                                Verifikasi email Anda
                            </h1>
                            <p style="margin: 0 0 12px; font-size: 14px; line-height: 1.6; color: #0F172A;">
                                Halo {{ $recipientName }},
                            </p>
                            <p style="margin: 0; font-size: 14px; line-height: 1.6; color: #475569;">
                                Terima kasih telah mendaftar di CampusSpace. Satu langkah lagi:
                                konfirmasi alamat email Anda dengan menekan tombol di bawah ini
                                agar bisa mulai memesan ruangan dan meja kantin kampus.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 28px 32px 0;" align="center">
                            <a href="{{ $verificationUrl }}" style="display: inline-block; background: #1D4ED8; color: #FFFFFF; text-decoration: none; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 15px; font-weight: 600; padding: 14px 32px; border-radius: 10px;">
                                Verifikasi Email Saya
                            </a>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 24px 32px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px;">
                                <tr>
                                    <td style="padding: 12px 16px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 12px; color: #64748B;">
                                        Email yang didaftarkan
                                        <div style="margin-top: 2px; font-size: 14px; font-weight: 600; color: #0F172A;">
                                            {{ $recipientEmail }}
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 16px 32px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                            <p style="margin: 0; font-size: 12px; line-height: 1.6; color: #64748B;">
                                Tautan verifikasi ini hanya berlaku {{ $expiresInMinutes }} menit
                                dan hanya dapat digunakan satu kali.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 24px 32px 32px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                            <hr style="border: none; border-top: 1px solid #E2E8F0; margin: 0 0 16px;">

                            <p style="margin: 0 0 6px; font-size: 12px; line-height: 1.6; color: #64748B;">
                                Jika tombol di atas tidak berfungsi, salin dan tempel tautan
                                berikut ke browser Anda:
                            </p>
                            <p style="margin: 0 0 16px; font-size: 12px; line-height: 1.6; color: #1D4ED8; word-break: break-all;">
                                {{ $verificationUrl }}
                            </p>

                            <p style="margin: 0; font-size: 12px; line-height: 1.6; color: #64748B;">
                                Jika Anda tidak merasa mendaftar di CampusSpace, abaikan saja
                                email ini — tidak ada akun yang aktif tanpa verifikasi.
                            </p>
                        </td>
                    </tr>
                </table>

                <p style="max-width: 560px; margin: 16px auto 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 11px; line-height: 1.6; color: #94A3B8; text-align: center;">
                    Email ini dikirim otomatis oleh sistem CampusSpace. Jangan membalas email ini.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
