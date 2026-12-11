import InputError from '@/Components/InputError';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, useForm } from '@inertiajs/react';

const ROLE_OPTIONS = [
    { value: 'User', label: 'User' },
    { value: 'Manager', label: 'Manager' },
    { value: 'CanteenStaff', label: 'CanteenStaff' },
];

export default function AdminUserForm({
    user,
    facilities,
    managedFacilityIds = [],
    assignedCanteenIds = [],
    isReadOnly = false,
}) {
    const initialRole = ROLE_OPTIONS.some((option) => option.value === user.role)
        ? user.role
        : 'User';

    const { data, setData, patch, processing, errors } = useForm({
        role: initialRole,
        facility_ids: managedFacilityIds,
    });

    const isManager = data.role === 'Manager';

    const submit = (event) => {
        event.preventDefault();

        if (isReadOnly) {
            return;
        }

        patch(route('admin.users.update', user.id));
    };

    return (
        <>
            <Head title={`Pengguna ${user.name}`} />

            <div className="mb-4">
                <Link
                    href={route('admin.users.index')}
                    className="text-sm font-medium text-[#1D4ED8] hover:text-[#1E40AF]"
                >
                    ← Kembali ke daftar pengguna
                </Link>
                <h1 className="mt-1 text-2xl font-bold text-[#0F172A]">
                    {user.name}
                </h1>
                <p className="text-sm text-[#475569]">
                    {user.email} · {user.nim_nip ?? 'Tanpa NIM/NIP'}
                </p>
                <p className="mt-2">
                    <span
                        className={`rounded-full px-3 py-1 text-xs font-semibold ${
                            user.is_admin
                                ? 'bg-purple-100 text-[#6D28D9]'
                                : 'bg-slate-200 text-[#475569]'
                        }`}
                    >
                        {user.role ?? 'Tanpa role'}{user.is_admin ? ' · Read-only' : ''}
                    </span>
                </p>
            </div>

            {isReadOnly ? (
                <div className="rounded-2xl border border-purple-200 bg-purple-50 p-5 text-sm text-[#581C87]">
                    Akun Admin bersifat read-only. Role Admin tidak dapat
                    diberikan, diubah, atau dicabut lewat halaman ini.
                </div>
            ) : (
                <form onSubmit={submit} className="space-y-5">
                    <fieldset
                        disabled={processing}
                        className="space-y-5 disabled:opacity-60"
                    >
                        <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                            <h2 className="text-base font-bold text-[#0F172A]">
                                Role pengguna
                            </h2>
                            <p className="mt-1 text-sm text-[#475569]">
                                Pilih satu role. Role Admin tidak tersedia di
                                halaman ini.
                            </p>

                            <div className="mt-4 grid gap-2 sm:grid-cols-3">
                                {ROLE_OPTIONS.map((option) => (
                                    <label
                                        key={option.value}
                                        className={`flex cursor-pointer items-start gap-3 rounded-lg border px-3 py-2 text-sm ${
                                            data.role === option.value
                                                ? 'border-[#1D4ED8] bg-blue-50'
                                                : 'border-[#E2E8F0]'
                                        }`}
                                    >
                                        <input
                                            type="radio"
                                            name="role"
                                            value={option.value}
                                            checked={data.role === option.value}
                                            onChange={(event) =>
                                                setData('role', event.target.value)
                                            }
                                            className="mt-0.5 text-[#1D4ED8]"
                                        />
                                        <span>
                                            <span className="block font-medium text-[#0F172A]">
                                                {option.label}
                                            </span>
                                            <span className="block text-xs text-[#475569]">
                                                {option.value === 'Manager'
                                                    ? 'Mengelola fasilitas yang ditugaskan.'
                                                    : option.value === 'CanteenStaff'
                                                      ? 'Penjaga kantin ter-assign.'
                                                      : 'Pengguna biasa.'}
                                            </span>
                                        </span>
                                    </label>
                                ))}
                            </div>
                            <InputError message={errors.role} className="mt-2" />
                        </section>

                        <section
                            className={`rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm ${
                                isManager ? '' : 'opacity-60'
                            }`}
                        >
                            <h2 className="text-base font-bold text-[#0F172A]">
                                Fasilitas ter-assign
                            </h2>
                            <p className="mt-1 text-sm text-[#475569]">
                                Bagian ini hanya aktif untuk role Manager.
                                Mencabut role Manager mengosongkan penugasan ini.
                            </p>

                            {facilities.length === 0 ? (
                                <p className="mt-3 rounded-lg border border-dashed border-[#E2E8F0] bg-slate-50 px-3 py-2 text-sm text-[#475569]">
                                    Belum ada fasilitas yang tersedia untuk ditugaskan.
                                </p>
                            ) : (
                                <div className="mt-4 grid gap-2 sm:grid-cols-2">
                                    {facilities.map((facility) => {
                                        const checked = data.facility_ids.includes(facility.id);

                                        return (
                                            <label
                                                key={facility.id}
                                                className={`flex items-start gap-3 rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm ${
                                                    isManager ? '' : 'pointer-events-none'
                                                }`}
                                            >
                                                <input
                                                    type="checkbox"
                                                    disabled={!isManager}
                                                    checked={checked}
                                                    onChange={(event) => {
                                                        const next = event.target.checked
                                                            ? [...data.facility_ids, facility.id]
                                                            : data.facility_ids.filter(
                                                                  (id) => id !== facility.id,
                                                              );

                                                        setData('facility_ids', next);
                                                    }}
                                                    className="mt-0.5 rounded border-[#E2E8F0] text-[#1D4ED8]"
                                                />
                                                <span>
                                                    <span className="block font-medium text-[#0F172A]">
                                                        {facility.name}
                                                    </span>
                                                    <span className="block text-xs text-[#475569]">
                                                        {facility.code}
                                                        {facility.building ? ` · ${facility.building}` : ''}
                                                        {facility.is_active ? '' : ' · Nonaktif'}
                                                    </span>
                                                </span>
                                            </label>
                                        );
                                    })}
                                </div>
                            )}
                            <InputError message={errors.facility_ids} className="mt-2" />
                            {!isManager && (
                                <p className="mt-3 text-xs text-[#475569]">
                                    Penugasan kantin untuk CanteenStaff tetap dikelola
                                    lewat form kantin. Saat ini pengguna ter-assign ke{' '}
                                    {assignedCanteenIds.length} kantin.
                                </p>
                            )}
                        </section>
                    </fieldset>

                    <div className="flex flex-wrap items-center gap-3">
                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-lg bg-[#1D4ED8] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1E40AF] disabled:opacity-60"
                        >
                            {processing ? 'Menyimpan…' : 'Simpan perubahan'}
                        </button>
                        <Link
                            href={route('admin.users.index')}
                            className="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2.5 text-sm font-medium text-[#0F172A] hover:bg-slate-50"
                        >
                            Batal
                        </Link>
                    </div>
                </form>
            )}
        </>
    );
}

AdminUserForm.layout = renderAppLayout;
