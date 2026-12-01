import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { useFocusFirstError } from '@/Hooks/useFocus';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        nim_nip: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    useFocusFirstError(errors);

    const submit = (e) => {
        e.preventDefault();

        post(route('register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <GuestLayout>
            <Head title="Daftar" />

            <h1 className="text-xl font-semibold text-gray-900">
                Buat akun CampusSpace
            </h1>
            <p className="mt-1 text-sm text-gray-600">
                Akun baru otomatis mendapat peran User.
            </p>

            <form onSubmit={submit} className="mt-6 space-y-4" noValidate>
                <div>
                    <InputLabel htmlFor="name" value="Nama lengkap" />

                    <TextInput
                        id="name"
                        name="name"
                        value={data.name}
                        className="mt-1 block w-full"
                        autoComplete="name"
                        isFocused={true}
                        required
                        aria-invalid={errors.name ? 'true' : undefined}
                        aria-describedby={errors.name ? 'name-error' : undefined}
                        onChange={(e) => setData('name', e.target.value)}
                    />

                    <InputError
                        id="name-error"
                        message={errors.name}
                        className="mt-2"
                    />
                </div>

                <div>
                    <InputLabel htmlFor="nim_nip" value="NIM / NIP (opsional)" />

                    <TextInput
                        id="nim_nip"
                        name="nim_nip"
                        value={data.nim_nip}
                        className="mt-1 block w-full"
                        autoComplete="off"
                        aria-describedby={
                            errors.nim_nip ? 'nim-nip-error' : undefined
                        }
                        onChange={(e) => setData('nim_nip', e.target.value)}
                    />

                    <InputError
                        id="nim-nip-error"
                        message={errors.nim_nip}
                        className="mt-2"
                    />
                </div>

                <div>
                    <InputLabel htmlFor="email" value="Email" />

                    <TextInput
                        id="email"
                        type="email"
                        name="email"
                        value={data.email}
                        className="mt-1 block w-full"
                        autoComplete="username"
                        required
                        aria-invalid={errors.email ? 'true' : undefined}
                        aria-describedby={
                            errors.email ? 'email-error' : undefined
                        }
                        onChange={(e) => setData('email', e.target.value)}
                    />

                    <InputError
                        id="email-error"
                        message={errors.email}
                        className="mt-2"
                    />
                </div>

                <div>
                    <InputLabel htmlFor="password" value="Password" />

                    <TextInput
                        id="password"
                        type="password"
                        name="password"
                        value={data.password}
                        className="mt-1 block w-full"
                        autoComplete="new-password"
                        required
                        aria-invalid={errors.password ? 'true' : undefined}
                        aria-describedby={
                            errors.password ? 'password-error' : undefined
                        }
                        onChange={(e) => setData('password', e.target.value)}
                    />

                    <InputError
                        id="password-error"
                        message={errors.password}
                        className="mt-2"
                    />
                </div>

                <div>
                    <InputLabel
                        htmlFor="password_confirmation"
                        value="Konfirmasi password"
                    />

                    <TextInput
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        value={data.password_confirmation}
                        className="mt-1 block w-full"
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
                    />

                    <InputError
                        id="password-confirmation-error"
                        message={errors.password_confirmation}
                        className="mt-2"
                    />
                </div>

                <div className="flex items-center justify-end gap-3 pt-2">
                    <Link
                        href={route('login')}
                        className="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        Sudah punya akun?
                    </Link>

                    <PrimaryButton disabled={processing}>
                        {processing ? 'Memproses…' : 'Daftar'}
                    </PrimaryButton>
                </div>
            </form>
        </GuestLayout>
    );
}
