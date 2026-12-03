import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Transition } from '@headlessui/react';
import { Link, useForm, usePage } from '@inertiajs/react';

const STUDENT_EMAIL_DOMAIN = '@students.untidar.ac.id';

const isStudentEmail = (email) =>
    email.trim().toLowerCase().endsWith(STUDENT_EMAIL_DOMAIN);

export default function UpdateProfileInformation({
    mustVerifyEmail,
    status,
    className = '',
}) {
    const user = usePage().props.auth.user;

    const { data, setData, patch, errors, processing, recentlySuccessful, setError } =
        useForm({
            name: user.name,
            email: user.email,
            phone: user.phone ?? '',
            nim_nip: user.nim_nip ?? '',
        });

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

        patch(route('profile.update'));
    };

    return (
        <section className={className}>
            <header>
                <h2 className="text-lg font-medium text-gray-900">
                    Informasi Profil
                </h2>

                <p className="mt-1 text-sm text-gray-600">
                    Perbarui nama, kontak, dan NPM/NIM akun Anda.
                </p>
            </header>

            <form onSubmit={submit} className="mt-6 space-y-6" noValidate>
                <div>
                    <InputLabel htmlFor="name" value="Nama lengkap" />

                    <TextInput
                        id="name"
                        className="mt-1 block w-full"
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        required
                        isFocused
                        autoComplete="name"
                        aria-describedby={errors.name ? 'name-error' : undefined}
                    />

                    <InputError
                        id="name-error"
                        className="mt-2"
                        message={errors.name}
                    />
                </div>

                <div>
                    <InputLabel htmlFor="email" value="Email" />

                    <TextInput
                        id="email"
                        type="email"
                        className="mt-1 block w-full"
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        required
                        autoComplete="username"
                        aria-describedby={
                            errors.email ? 'email-error email-hint' : 'email-hint'
                        }
                    />

                    <p id="email-hint" className="mt-1 text-xs text-gray-500">
                        Wajib menggunakan email kampus berakhiran{' '}
                        {STUDENT_EMAIL_DOMAIN}.
                    </p>

                    <InputError
                        id="email-error"
                        className="mt-2"
                        message={errors.email}
                    />
                </div>

                <div>
                    <InputLabel htmlFor="phone" value="Nomor telepon" />

                    <TextInput
                        id="phone"
                        className="mt-1 block w-full"
                        value={data.phone}
                        onChange={(e) => setData('phone', e.target.value)}
                        autoComplete="tel"
                        aria-describedby={
                            errors.phone ? 'phone-error' : undefined
                        }
                    />

                    <InputError
                        id="phone-error"
                        className="mt-2"
                        message={errors.phone}
                    />
                </div>

                <div>
                    <InputLabel htmlFor="nim_nip" value="NPM / NIM" />

                    <TextInput
                        id="nim_nip"
                        className="mt-1 block w-full"
                        value={data.nim_nip}
                        onChange={(e) => setData('nim_nip', e.target.value)}
                        autoComplete="off"
                        required
                        aria-invalid={errors.nim_nip ? 'true' : undefined}
                        aria-describedby={
                            errors.nim_nip ? 'nim-nip-error' : undefined
                        }
                    />

                    <InputError
                        id="nim-nip-error"
                        className="mt-2"
                        message={errors.nim_nip}
                    />
                </div>

                {mustVerifyEmail && user.email_verified_at === null && (
                    <div>
                        <p className="mt-2 text-sm text-gray-800">
                            Email Anda belum terverifikasi.
                            <Link
                                href={route('verification.send')}
                                method="post"
                                as="button"
                                className="ms-1 rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                            >
                                Kirim ulang email verifikasi.
                            </Link>
                        </p>

                        {status === 'verification-link-sent' && (
                            <div className="mt-2 text-sm font-medium text-green-600">
                                Tautan verifikasi baru telah dikirim ke email
                                Anda.
                            </div>
                        )}
                    </div>
                )}

                <div className="flex items-center gap-4">
                    <PrimaryButton disabled={processing}>
                        {processing ? 'Menyimpan…' : 'Simpan'}
                    </PrimaryButton>

                    <Transition
                        show={recentlySuccessful}
                        enter="transition ease-in-out"
                        enterFrom="opacity-0"
                        leave="transition ease-in-out"
                        leaveTo="opacity-0"
                    >
                        <p className="text-sm text-gray-600">Tersimpan.</p>
                    </Transition>
                </div>
            </form>
        </section>
    );
}
