import PrimaryButton from '@/Components/PrimaryButton';
import { renderGuestLayout } from '@/Layouts/GuestLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const AUTH_CHANNEL = 'campusspace-auth';
const STATUS_POLL_INTERVAL = 6000;

export default function VerifyEmail({ status }) {
    const { post, processing } = useForm({});
    const [isVerified, setIsVerified] = useState(false);
    const handled = useRef(false);

    const submit = (e) => {
        e.preventDefault();

        post(route('verification.send'));
    };

    useEffect(() => {
        let closeTimer = null;
        let redirectTimer = null;
        let activeController = null;
        let unmounted = false;

        const finish = () => {
            if (handled.current || unmounted) {
                return;
            }

            handled.current = true;
            router.flushAll();
            setIsVerified(true);

            closeTimer = window.setTimeout(() => {
                if (unmounted) {
                    return;
                }

                try {
                    // Tab ini dibuka dari tautan email, jadi sebagian besar
                    // browser menolak menutupnya lewat script.
                    window.close();
                } catch {
                    // Diabaikan, kita pakai jalur pengalihan di bawah.
                }

                redirectTimer = window.setTimeout(() => {
                    if (!unmounted) {
                        window.location.replace(route('dashboard'));
                    }
                }, 250);
            }, 800);
        };

        let channel = null;

        if (typeof BroadcastChannel !== 'undefined') {
            channel = new BroadcastChannel(AUTH_CHANNEL);
            channel.onmessage = (event) => {
                if (event.data?.type === 'email-verified') {
                    finish();
                }
            };
        }

        // Cadangan untuk kasus email diverifikasi dari browser/perangkat lain.
        const checkStatus = async () => {
            if (document.hidden || handled.current || unmounted) {
                return;
            }

            activeController?.abort();
            const controller = new AbortController();
            activeController = controller;

            try {
                const response = await fetch(route('verification.status'), {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    signal: controller.signal,
                });

                if (!response.ok || unmounted) {
                    return;
                }

                const data = await response.json();

                if (data.verified) {
                    finish();
                }
            } catch {
                // Abaikan (termasuk AbortError), percobaan berikutnya akan mengulang.
            }
        };

        const handleVisibilityChange = () => {
            if (!document.hidden) {
                checkStatus();
            }
        };

        const timer = window.setInterval(checkStatus, STATUS_POLL_INTERVAL);

        document.addEventListener('visibilitychange', handleVisibilityChange);

        return () => {
            unmounted = true;
            window.clearInterval(timer);
            if (closeTimer) {
                window.clearTimeout(closeTimer);
            }
            if (redirectTimer) {
                window.clearTimeout(redirectTimer);
            }
            activeController?.abort();
            document.removeEventListener(
                'visibilitychange',
                handleVisibilityChange,
            );

            if (channel) {
                channel.close();
            }
        };
    }, []);

    return (
        <>
            <Head title="Verifikasi Email" />

            <div className="mb-4 text-sm text-gray-600">
                Terima kasih telah mendaftar! Sebelum memulai, mohon verifikasi
                alamat email Anda dengan mengklik tautan yang baru saja kami
                kirimkan. Jika Anda tidak menerima email tersebut, kami akan
                dengan senang hati mengirimkannya lagi.
            </div>

            {status === 'verification-link-sent' && (
                <div className="mb-4 text-sm font-medium text-green-600">
                    Tautan verifikasi baru telah dikirim ke alamat email yang
                    Anda daftarkan.
                </div>
            )}

            {isVerified ? (
                <div
                    role="status"
                    className="mb-4 rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm font-medium text-green-700"
                >
                    Email berhasil diverifikasi. Mengalihkan Anda ke dasbor…
                </div>
            ) : (
                <p className="mb-4 flex items-center gap-2 text-xs text-gray-500">
                    <span
                        aria-hidden="true"
                        className="h-1.5 w-1.5 animate-pulse rounded-full bg-green-500"
                    />
                    Halaman ini otomatis diperbarui begitu email Anda
                    terverifikasi.
                </p>
            )}

            <form onSubmit={submit}>
                <div className="mt-4 flex items-center justify-between">
                    <PrimaryButton disabled={processing || isVerified}>
                        {processing
                            ? 'Mengirim…'
                            : 'Kirim Ulang Email Verifikasi'}
                    </PrimaryButton>

                    <Link
                        href={route('logout')}
                        method="post"
                        as="button"
                        onSuccess={() => router.flushAll()}
                        className="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        Keluar
                    </Link>
                </div>
            </form>
        </>
    );
}

VerifyEmail.layout = renderGuestLayout;
