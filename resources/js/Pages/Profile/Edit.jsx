import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head } from '@inertiajs/react';
import DeleteUserForm from './Partials/DeleteUserForm';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';
import UpdateProfilePictureForm from './Partials/UpdateProfilePictureForm';

export default function Edit({ mustVerifyEmail, status }) {
    return (
        <>
            <Head title="Profil Saya" />

            <div className="space-y-6">
                <header>
                    <h1 className="text-2xl font-bold tracking-tight text-[#0F172A]">
                        Profil Saya
                    </h1>
                    <p className="mt-1 text-sm text-[#475569]">
                        Kelola foto, informasi akun, kata sandi, dan keamanan
                        akun Anda.
                    </p>
                </header>

                <div className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
                    <UpdateProfilePictureForm className="max-w-xl" />
                </div>

                <div className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
                    <UpdateProfileInformationForm
                        mustVerifyEmail={mustVerifyEmail}
                        status={status}
                        className="max-w-xl"
                    />
                </div>

                <div className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
                    <UpdatePasswordForm className="max-w-xl" />
                </div>

                <div className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
                    <DeleteUserForm className="max-w-xl" />
                </div>
            </div>
        </>
    );
}

Edit.layout = renderAppLayout;
