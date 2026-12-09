import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import { Transition } from '@headlessui/react';
import { useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

const EXTENSION_MIME_TYPES = {
    jpg: 'image/jpeg',
    jpeg: 'image/jpeg',
    png: 'image/png',
    webp: 'image/webp',
};

const DANGEROUS_EXTENSIONS = [
    'php',
    'php3',
    'php4',
    'php5',
    'php7',
    'phps',
    'phtml',
    'phar',
    'asp',
    'aspx',
    'jsp',
    'jspx',
    'cgi',
    'pl',
    'py',
    'pyc',
    'rb',
    'sh',
    'bash',
    'zsh',
    'exe',
    'com',
    'bat',
    'cmd',
    'scr',
    'msi',
    'dll',
    'so',
    'html',
    'htm',
    'xhtml',
    'shtml',
    'xml',
    'svg',
    'js',
    'mjs',
    'jar',
    'war',
    'swf',
    'htaccess',
];

const MAX_SIZE = 2 * 1024 * 1024;

function getInitials(name = '') {
    const parts = name.trim().split(/\s+/).filter(Boolean);

    if (parts.length === 0) {
        return '?';
    }

    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }

    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}

/**
 * Pemeriksaan awal di browser sebelum berkas dikirim. Pemeriksaan ini hanya
 * untuk masukan pengguna; validasi akhir tetap dilakukan server.
 */
function validateClientFile(file) {
    const segments = file.name.toLowerCase().split('.');

    if (segments.length < 2 || segments[0] === '') {
        return 'Foto profil harus berupa gambar JPG, JPEG, PNG, atau WebP.';
    }

    const extension = segments[segments.length - 1];
    const innerExtensions = segments.slice(1, -1);

    if (innerExtensions.some((part) => DANGEROUS_EXTENSIONS.includes(part))) {
        return 'Nama file mengandung ekstensi berbahaya. Gunakan nama file biasa tanpa ekstensi ganda, misalnya foto.jpg.';
    }

    if (!ALLOWED_EXTENSIONS.includes(extension)) {
        return 'Foto profil harus berupa gambar JPG, JPEG, PNG, atau WebP.';
    }

    if (file.type && file.type !== EXTENSION_MIME_TYPES[extension]) {
        return 'Ekstensi foto tidak cocok dengan isi gambarnya. Unggah ulang file gambar yang asli.';
    }

    if (file.size > MAX_SIZE) {
        return 'Ukuran foto profil maksimal 2 MB.';
    }

    return null;
}

export default function UpdateProfilePictureForm({ className = '' }) {
    const user = usePage().props.auth.user;
    const fileInput = useRef(null);
    const [preview, setPreview] = useState(null);
    const [clientError, setClientError] = useState(null);

    const { data, setData, post, errors, processing, progress, recentlySuccessful } =
        useForm({
            avatar: null,
        });

    useEffect(() => {
        return () => {
            if (preview) {
                URL.revokeObjectURL(preview);
            }
        };
    }, [preview]);

    const clearSelection = () => {
        setData('avatar', null);
        setPreview(null);
        setClientError(null);

        if (fileInput.current) {
            fileInput.current.value = '';
        }
    };

    const handleFile = (event) => {
        const file = event.target.files?.[0] ?? null;

        setClientError(null);

        if (!file) {
            clearSelection();
            return;
        }

        const validationError = validateClientFile(file);

        if (validationError) {
            setClientError(validationError);
            setData('avatar', null);
            setPreview(null);
            event.target.value = '';
            return;
        }

        setData('avatar', file);
        setPreview(URL.createObjectURL(file));
    };

    const submit = (event) => {
        event.preventDefault();

        if (!data.avatar) {
            setClientError('Pilih foto profil terlebih dahulu.');
            return;
        }

        post(route('profile.avatar.update'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => clearSelection(),
            onError: () => {
                setPreview(null);

                if (fileInput.current) {
                    fileInput.current.value = '';
                }
            },
        });
    };

    const displayedImage = preview ?? user.avatar_url;

    return (
        <section className={className}>
            <header>
                <h2 className="text-lg font-medium text-gray-900">
                    Foto Profil
                </h2>

                <p className="mt-1 text-sm text-gray-600">
                    Unggah gambar .jpg, .jpeg, .png, atau .webp maksimal 2 MB.
                    Foto akan otomatis dikonversi menjadi .webp oleh server.
                </p>
            </header>

            <form onSubmit={submit} className="mt-6 space-y-6" noValidate>
                <div className="flex flex-col gap-5 sm:flex-row sm:items-start">
                    {displayedImage ? (
                        <img
                            src={displayedImage}
                            alt={`Foto profil ${user.name}`}
                            className="h-24 w-24 shrink-0 rounded-full object-cover ring-2 ring-gray-100"
                        />
                    ) : (
                        <span
                            aria-hidden="true"
                            className="inline-flex h-24 w-24 shrink-0 items-center justify-center rounded-full bg-gray-800 text-2xl font-semibold text-white"
                        >
                            {getInitials(user.name)}
                        </span>
                    )}

                    <div className="w-full max-w-md">
                        <InputLabel htmlFor="avatar" value="Pilih gambar" />

                        <input
                            id="avatar"
                            ref={fileInput}
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            onChange={handleFile}
                            aria-invalid={clientError || errors.avatar ? 'true' : undefined}
                            aria-describedby={
                                clientError || errors.avatar
                                    ? 'avatar-error avatar-hint'
                                    : 'avatar-hint'
                            }
                            className="mt-1 block w-full text-sm text-gray-600 file:mr-4 file:rounded-md file:border-0 file:bg-gray-800 file:px-4 file:py-2 file:text-xs file:font-semibold file:uppercase file:tracking-widest file:text-white hover:file:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                        />

                        <p id="avatar-hint" className="mt-1 text-xs text-gray-500">
                            Ekstensi ganda seperti .php.jpg ditolak, meskipun
                            isinya gambar. Minimal 64x64 piksel.
                        </p>

                        <InputError
                            id="avatar-error"
                            className="mt-2"
                            message={clientError ?? errors.avatar}
                        />
                    </div>
                </div>

                {progress && (
                    <progress
                        value={progress.percentage}
                        max="100"
                        className="block w-full max-w-md"
                        aria-label="Progres unggahan foto profil"
                    >
                        {progress.percentage}%
                    </progress>
                )}

                <div className="flex items-center gap-4">
                    <PrimaryButton disabled={processing || !data.avatar}>
                        {processing ? 'Mengunggah…' : 'Unggah Foto Profil'}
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
