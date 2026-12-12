import Checkbox from '@/Components/Checkbox';
import InputError from '@/Components/InputError';
import { useFocusFirstError } from '@/Hooks/useFocus';
import { renderGuestLayout } from '@/Layouts/GuestLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function Login({ status, canResetPassword }) {
    const [showPassword, setShowPassword] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    useFocusFirstError(errors);

    const submit = (e) => {
        e.preventDefault();

        post(route('login'), {
            onSuccess: () => router.flushAll(),
            onFinish: () => reset('password'),
        });
    };

    return (
        <>
            <Head title="Masuk" />

            <h1 className="text-2xl font-bold tracking-tight text-[#0F172A] sm:text-[28px]">
                Masuk ke CampusSpace
            </h1>
            <p className="mt-2 text-sm leading-relaxed text-[#64748B]">
                Reservasi ruangan dan meja kantin kampus dalam satu platform.
            </p>

            {status && (
                <div
                    role="status"
                    className="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm font-medium text-[#047857]"
                >
                    {status}
                </div>
            )}

            <form onSubmit={submit} className="mt-6 space-y-4" noValidate>
                <div>
                    <label htmlFor="email" className="sr-only">
                        Email Kampus
                    </label>
                    <div className="relative">
                        <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#64748B]">
                            <svg
                                aria-hidden="true"
                                className="h-5 w-5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="1.8"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <rect
                                    x="2"
                                    y="4"
                                    width="20"
                                    height="16"
                                    rx="2"
                                />
                                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                            </svg>
                        </span>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value={data.email}
                            placeholder="Email Kampus"
                            autoComplete="username"
                            autoFocus
                            required
                            aria-invalid={errors.email ? 'true' : undefined}
                            aria-describedby={
                                errors.email ? 'email-error' : undefined
                            }
                            onChange={(e) => setData('email', e.target.value)}
                            className="block w-full rounded-xl border-[#E2E8F0] bg-white py-3 pl-11 pr-4 text-sm text-[#0F172A] placeholder:text-[#94A3B8] focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                        />
                    </div>
                    <InputError
                        id="email-error"
                        message={errors.email}
                        className="mt-1.5"
                    />
                </div>

                <div>
                    <label htmlFor="password" className="sr-only">
                        Kata Sandi
                    </label>
                    <div className="relative">
                        <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#64748B]">
                            <svg
                                aria-hidden="true"
                                className="h-5 w-5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="1.8"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <rect
                                    x="3"
                                    y="11"
                                    width="18"
                                    height="11"
                                    rx="2"
                                    ry="2"
                                />
                                <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                            </svg>
                        </span>
                        <input
                            id="password"
                            type={showPassword ? 'text' : 'password'}
                            name="password"
                            value={data.password}
                            placeholder="Kata Sandi"
                            autoComplete="current-password"
                            required
                            aria-invalid={errors.password ? 'true' : undefined}
                            aria-describedby={
                                errors.password ? 'password-error' : undefined
                            }
                            onChange={(e) =>
                                setData('password', e.target.value)
                            }
                            className="block w-full rounded-xl border-[#E2E8F0] bg-white py-3 pl-11 pr-11 text-sm text-[#0F172A] placeholder:text-[#94A3B8] focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                        />
                        <button
                            type="button"
                            onClick={() => setShowPassword((prev) => !prev)}
                            aria-label={
                                showPassword
                                    ? 'Sembunyikan kata sandi'
                                    : 'Tampilkan kata sandi'
                            }
                            className="absolute inset-y-0 right-0 flex items-center pr-3.5 text-[#64748B] transition hover:text-[#0F172A]"
                        >
                            {showPassword ? (
                                <svg
                                    aria-hidden="true"
                                    className="h-5 w-5"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.8"
                                >
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            ) : (
                                <svg
                                    aria-hidden="true"
                                    className="h-5 w-5"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.8"
                                >
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                                    <line x1="1" y1="1" x2="23" y2="23" />
                                </svg>
                            )}
                        </button>
                    </div>
                    <InputError
                        id="password-error"
                        message={errors.password}
                        className="mt-1.5"
                    />
                </div>

                <div className="flex items-center justify-between pt-1">
                    <label className="flex cursor-pointer items-center">
                        <Checkbox
                            name="remember"
                            checked={data.remember}
                            onChange={(e) =>
                                setData('remember', e.target.checked)
                            }
                        />
                        <span className="ms-2 text-sm text-[#475569]">
                            Ingat saya
                        </span>
                    </label>

                    {canResetPassword && (
                        <Link
                            href={route('password.request')}
                            prefetch
                            className="text-sm font-semibold text-[#1D4ED8] transition hover:text-[#1E40AF] hover:underline"
                        >
                            Lupa kata sandi?
                        </Link>
                    )}
                </div>

                <button
                    type="submit"
                    disabled={processing}
                    className="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#1D4ED8] px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF] focus:outline-none focus:ring-2 focus:ring-[#1D4ED8] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span>{processing ? 'Memproses…' : 'Masuk'}</span>
                    {!processing && <span aria-hidden="true">›</span>}
                </button>
            </form>

            <div className="my-6 flex items-center gap-3">
                <div className="h-px flex-1 bg-[#E2E8F0]" />
                <span className="text-xs font-medium text-[#94A3B8]">atau</span>
                <div className="h-px flex-1 bg-[#E2E8F0]" />
            </div>

            <p className="text-center text-sm text-[#475569]">
                Belum punya akun?{' '}
                <Link
                    href={route('register')}
                    prefetch
                    className="font-semibold text-[#1D4ED8] transition hover:text-[#1E40AF] hover:underline"
                >
                    Daftar sekarang
                </Link>
            </p>
        </>
    );
}

Login.layout = renderGuestLayout;
