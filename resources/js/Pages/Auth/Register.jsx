import InputError from '@/Components/InputError';
import { useFocusFirstError } from '@/Hooks/useFocus';
import { renderGuestLayout } from '@/Layouts/GuestLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const STUDENT_EMAIL_DOMAIN = '@students.untidar.ac.id';

const PASSWORD_REQUIREMENTS = [
    {
        id: 'length',
        label: '5–18 karakter',
        error: 'Kata sandi harus terdiri dari 5 sampai 18 karakter.',
        test: (value) => value.length >= 5 && value.length <= 18,
    },
    {
        id: 'mixedCase',
        label: 'Huruf besar (A-Z) dan huruf kecil (a-z)',
        error: 'Kata sandi harus memuat huruf besar dan huruf kecil.',
        test: (value) => /[A-Z]/.test(value) && /[a-z]/.test(value),
    },
    {
        id: 'number',
        label: 'Minimal 1 angka (0-9)',
        error: 'Kata sandi harus memuat setidaknya satu angka.',
        test: (value) => /\d/.test(value),
    },
    {
        id: 'symbol',
        label: 'Minimal 1 karakter spesial (contoh: !@#$%)',
        error: 'Kata sandi harus memuat setidaknya satu karakter spesial.',
        test: (value) => /[^\p{L}\p{N}\s]/u.test(value),
    },
];

const isStudentEmail = (email) =>
    email.trim().toLowerCase().endsWith(STUDENT_EMAIL_DOMAIN);

export default function Register() {
    const [showPassword, setShowPassword] = useState(false);

    const { data, setData, post, processing, errors, reset, setError } = useForm({
        name: '',
        nim_nip: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    useFocusFirstError(errors);

    const submit = (e) => {
        e.preventDefault();

        if (!isStudentEmail(data.email)) {
            setError('email', `Email wajib menggunakan domain ${STUDENT_EMAIL_DOMAIN}.`);
            return;
        }

        if (!data.nim_nip.trim()) {
            setError('nim_nip', 'NPM / NIM wajib diisi.');
            return;
        }

        const failedPasswordRule = PASSWORD_REQUIREMENTS.find(
            (requirement) => !requirement.test(data.password),
        );
        if (failedPasswordRule) {
            setError('password', failedPasswordRule.error);
            return;
        }

        post(route('register'), {
            onSuccess: () => router.flushAll(),
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <>
            <Head title="Daftar" />

            <h1 className="text-2xl font-bold tracking-tight text-[#0F172A] sm:text-[28px]">
                Daftar ke CampusSpace
            </h1>
            <p className="mt-2 text-sm leading-relaxed text-[#64748B]">
                Buat akun kampus untuk mulai memesan ruangan dan meja kantin.
            </p>

            <form onSubmit={submit} className="mt-6 space-y-3.5" noValidate>
                <div>
                    <label htmlFor="name" className="sr-only">
                        Nama lengkap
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
                            >
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                <circle cx="12" cy="7" r="4" />
                            </svg>
                        </span>
                        <input
                            id="name"
                            name="name"
                            value={data.name}
                            placeholder="Nama Lengkap"
                            autoComplete="name"
                            autoFocus
                            required
                            aria-invalid={errors.name ? 'true' : undefined}
                            aria-describedby={
                                errors.name ? 'name-error' : undefined
                            }
                            onChange={(e) => setData('name', e.target.value)}
                            className="block w-full rounded-xl border-[#E2E8F0] bg-white py-2.5 pl-11 pr-4 text-sm text-[#0F172A] placeholder:text-[#94A3B8] focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                        />
                    </div>
                    <InputError
                        id="name-error"
                        message={errors.name}
                        className="mt-1.5"
                    />
                </div>

                <div>
                    <label htmlFor="nim_nip" className="sr-only">
                        NPM / NIM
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
                            >
                                <rect
                                    x="3"
                                    y="4"
                                    width="18"
                                    height="16"
                                    rx="2"
                                />
                                <path d="M7 8h4M7 12h10M7 16h6" />
                            </svg>
                        </span>
                        <input
                            id="nim_nip"
                            name="nim_nip"
                            value={data.nim_nip}
                            placeholder="NPM / NIM"
                            autoComplete="off"
                            required
                            aria-invalid={errors.nim_nip ? 'true' : undefined}
                            aria-describedby={
                                errors.nim_nip ? 'nim-nip-error' : undefined
                            }
                            onChange={(e) => setData('nim_nip', e.target.value)}
                            className="block w-full rounded-xl border-[#E2E8F0] bg-white py-2.5 pl-11 pr-4 text-sm text-[#0F172A] placeholder:text-[#94A3B8] focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                        />
                    </div>
                    <InputError
                        id="nim-nip-error"
                        message={errors.nim_nip}
                        className="mt-1.5"
                    />
                </div>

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
                            placeholder={`nama${STUDENT_EMAIL_DOMAIN}`}
                            autoComplete="username"
                            required
                            aria-invalid={errors.email ? 'true' : undefined}
                            aria-describedby={
                                errors.email ? 'email-error email-hint' : 'email-hint'
                            }
                            onChange={(e) => setData('email', e.target.value)}
                            className="block w-full rounded-xl border-[#E2E8F0] bg-white py-2.5 pl-11 pr-4 text-sm text-[#0F172A] placeholder:text-[#94A3B8] focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                        />
                    </div>
                    <p id="email-hint" className="mt-1.5 text-xs text-[#64748B]">
                        Wajib menggunakan email kampus berakhiran{' '}
                        {STUDENT_EMAIL_DOMAIN}.
                    </p>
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
                            autoComplete="new-password"
                            required
                            aria-invalid={errors.password ? 'true' : undefined}
                            aria-describedby={
                                errors.password
                                    ? 'password-error password-requirements'
                                    : 'password-requirements'
                            }
                            onChange={(e) =>
                                setData('password', e.target.value)
                            }
                            className="block w-full rounded-xl border-[#E2E8F0] bg-white py-2.5 pl-11 pr-11 text-sm text-[#0F172A] placeholder:text-[#94A3B8] focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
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
                    <ul
                        id="password-requirements"
                        className="mt-2 grid grid-cols-1 gap-1 text-xs text-[#64748B]"
                    >
                        {PASSWORD_REQUIREMENTS.map((requirement) => {
                            const met =
                                data.password.length > 0 &&
                                requirement.test(data.password);

                            return (
                                <li
                                    key={requirement.id}
                                    className={`flex items-center gap-1.5 transition-colors ${
                                        met
                                            ? 'font-medium text-emerald-600'
                                            : 'text-[#64748B]'
                                    }`}
                                >
                                    <span aria-hidden="true">
                                        {met ? '✓' : '•'}
                                    </span>
                                    <span>{requirement.label}</span>
                                </li>
                            );
                        })}
                    </ul>
                </div>

                <div>
                    <label
                        htmlFor="password_confirmation"
                        className="sr-only"
                    >
                        Konfirmasi Kata Sandi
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
                            id="password_confirmation"
                            type={showPassword ? 'text' : 'password'}
                            name="password_confirmation"
                            value={data.password_confirmation}
                            placeholder="Konfirmasi Kata Sandi"
                            autoComplete="new-password"
                            required
                            aria-describedby={
                                errors.password_confirmation
                                    ? 'password-confirmation-error'
                                    : undefined
                            }
                            onChange={(e) =>
                                setData('password_confirmation', e.target.value)
                            }
                            className="block w-full rounded-xl border-[#E2E8F0] bg-white py-2.5 pl-11 pr-4 text-sm text-[#0F172A] placeholder:text-[#94A3B8] focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                        />
                    </div>
                    <InputError
                        id="password-confirmation-error"
                        message={errors.password_confirmation}
                        className="mt-1.5"
                    />
                </div>

                <button
                    type="submit"
                    disabled={processing}
                    className="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#1D4ED8] px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF] focus:outline-none focus:ring-2 focus:ring-[#1D4ED8] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span>{processing ? 'Memproses…' : 'Daftar'}</span>
                    {!processing && <span aria-hidden="true">›</span>}
                </button>
            </form>

            <div className="my-5 flex items-center gap-3">
                <div className="h-px flex-1 bg-[#E2E8F0]" />
                <span className="text-xs font-medium text-[#94A3B8]">atau</span>
                <div className="h-px flex-1 bg-[#E2E8F0]" />
            </div>

            <p className="text-center text-sm text-[#475569]">
                Sudah punya akun?{' '}
                <Link
                    href={route('login')}
                    prefetch
                    className="font-semibold text-[#1D4ED8] transition hover:text-[#1E40AF] hover:underline"
                >
                    Masuk sekarang
                </Link>
            </p>
        </>
    );
}

Register.layout = renderGuestLayout;
