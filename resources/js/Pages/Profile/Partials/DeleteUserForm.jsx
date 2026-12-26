import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { useForm } from '@inertiajs/react';
import { useRef, useState } from 'react';

export default function DeleteUserForm({ className = '' }) {
    const [confirmingUserDeletion, setConfirmingUserDeletion] = useState(false);
    const passwordInput = useRef();

    const {
        data,
        setData,
        delete: destroy,
        processing,
        reset,
        errors,
        clearErrors,
    } = useForm({
        password: '',
    });

    const confirmUserDeletion = () => {
        setConfirmingUserDeletion(true);
    };

    const deleteUser = (e) => {
        e.preventDefault();

        destroy(route('profile.destroy'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
            onError: () => passwordInput.current.focus(),
            onFinish: () => reset(),
        });
    };

    const closeModal = () => {
        setConfirmingUserDeletion(false);

        clearErrors();
        reset();
    };

    return (
        <section className={`space-y-6 ${className}`}>
            <header>
                <h2 className="text-lg font-semibold text-[#0F203B]">
                    Hapus Akun
                </h2>

                <p className="mt-1 text-sm text-[#475569]">
                    Setelah akun dihapus, seluruh data dan sumber dayanya akan
                    dihapus permanen. Sebelum menghapus, unduh dulu data atau
                    informasi yang ingin Anda simpan.
                </p>
            </header>

            <DangerButton onClick={confirmUserDeletion}>
                Hapus Akun
            </DangerButton>

            <Modal show={confirmingUserDeletion} onClose={closeModal}>
                <form onSubmit={deleteUser} className="p-6" noValidate>
                    <h2 className="text-lg font-medium text-[#0F203B]">
                        Yakin ingin menghapus akun Anda?
                    </h2>

                    <p className="mt-1 text-sm text-[#475569]">
                        Masukkan kata sandi untuk mengonfirmasi penghapusan
                        permanen akun Anda.
                    </p>

                    <div className="mt-6">
                        <InputLabel
                            htmlFor="delete_password"
                            value="Kata Sandi"
                            className="sr-only"
                        />

                        <TextInput
                            id="delete_password"
                            type="password"
                            name="password"
                            ref={passwordInput}
                            value={data.password}
                            onChange={(e) =>
                                setData('password', e.target.value)
                            }
                            className="mt-1 block w-3/4"
                            isFocused
                            placeholder="Kata Sandi"
                            aria-invalid={errors.password ? 'true' : undefined}
                            aria-describedby={
                                errors.password
                                    ? 'delete-password-error'
                                    : undefined
                            }
                        />

                        <InputError
                            id="delete-password-error"
                            message={errors.password}
                            className="mt-2"
                        />
                    </div>

                    <div className="mt-6 flex justify-end">
                        <SecondaryButton onClick={closeModal}>
                            Batal
                        </SecondaryButton>

                        <DangerButton className="ms-3" disabled={processing}>
                            Hapus Akun
                        </DangerButton>
                    </div>
                </form>
            </Modal>
        </section>
    );
}
