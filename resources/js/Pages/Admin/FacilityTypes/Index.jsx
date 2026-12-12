import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';

function defaultRulesSummary(type) {
    return `Buffer ${type.default_buffer_minutes} mnt · Durasi ${type.default_min_duration_minutes}–${type.default_max_duration_minutes} mnt · Notice ${type.default_min_notice_hours} jam · Advance ${type.default_max_advance_days} hari · Kuota ${type.default_weekly_quota}/minggu · ${type.requires_approval ? 'Perlu approval' : 'Auto-approve'}`;
}

export default function AdminFacilityTypesIndex({ facilityTypes }) {
    const archive = (facilityType) => {
        if (
            !window.confirm(
                `Arsipkan ${facilityType.name}? Tipe fasilitas akan disembunyikan dari filter katalog publik.`,
            )
        ) {
            return;
        }

        router.post(
            route('admin.facility-types.archive', facilityType.id),
            {},
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Master Tipe Fasilitas" />

            <div className="mb-5 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold text-[#0F172A]">
                        Master Tipe Fasilitas
                    </h1>
                    <p className="mt-1 text-sm text-[#475569]">
                        Kelola tipe fasilitas dan aturan default bookingnya.
                    </p>
                </div>
                <Link
                    href={route('admin.facility-types.create')}
                    className="rounded-lg bg-[#1D4ED8] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1E40AF]"
                >
                    + Tipe baru
                </Link>
            </div>

            {facilityTypes.length === 0 ? (
                <div className="rounded-2xl border border-dashed border-[#E2E8F0] bg-white p-8 text-center">
                    <p className="text-base font-semibold text-[#0F172A]">
                        Belum ada tipe fasilitas
                    </p>
                    <p className="mt-1 text-sm text-[#475569]">
                        Tambahkan tipe pertama, lalu tentukan aturan default
                        bookingnya.
                    </p>
                    <Link
                        href={route('admin.facility-types.create')}
                        className="mt-4 inline-block rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-medium text-white hover:bg-[#1E40AF]"
                    >
                        Tambah tipe fasilitas
                    </Link>
                </div>
            ) : (
                <>
                    <div className="hidden overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm md:block">
                        <table className="min-w-full divide-y divide-[#E2E8F0] text-sm">
                            <thead className="bg-[#F8FAFC] text-left text-xs font-semibold uppercase tracking-wide text-[#475569]">
                                <tr>
                                    <th scope="col" className="px-4 py-3">
                                        Tipe Fasilitas
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        Aturan Default
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        Fasilitas
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        Status
                                    </th>
                                    <th scope="col" className="px-4 py-3 text-right">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#E2E8F0]">
                                {facilityTypes.map((facilityType) => (
                                    <tr key={facilityType.id}>
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-[#0F172A]">
                                                {facilityType.name}
                                            </p>
                                            <p className="text-xs text-[#475569]">
                                                {facilityType.slug}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 text-xs leading-relaxed text-[#475569]">
                                            {defaultRulesSummary(facilityType)}
                                        </td>
                                        <td className="px-4 py-3 text-[#475569]">
                                            {facilityType.facilities_count}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                                    facilityType.is_active
                                                        ? 'bg-green-100 text-[#15803D]'
                                                        : 'bg-slate-200 text-[#475569]'
                                                }`}
                                            >
                                                {facilityType.is_active
                                                    ? 'Aktif'
                                                    : 'Diarsipkan'}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex items-center justify-end gap-2">
                                                <Link
                                                    href={route(
                                                        'admin.facility-types.edit',
                                                        facilityType.id,
                                                    )}
                                                    className="rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs font-medium text-[#0F172A] hover:bg-slate-50"
                                                >
                                                    Edit
                                                </Link>
                                                {facilityType.is_active && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            archive(facilityType)
                                                        }
                                                        className="rounded-lg border border-red-200 px-2.5 py-1.5 text-xs font-medium text-[#B91C1C] hover:bg-red-50"
                                                    >
                                                        Arsipkan
                                                    </button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <ul className="space-y-3 md:hidden">
                        {facilityTypes.map((facilityType) => (
                            <li
                                key={facilityType.id}
                                className="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm"
                            >
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <p className="font-semibold text-[#0F172A]">
                                            {facilityType.name}
                                        </p>
                                        <p className="text-xs text-[#475569]">
                                            {facilityType.slug} ·{' '}
                                            {facilityType.facilities_count}{' '}
                                            fasilitas
                                        </p>
                                        <p className="mt-1 text-xs leading-relaxed text-[#475569]">
                                            {defaultRulesSummary(facilityType)}
                                        </p>
                                    </div>
                                    <span
                                        className={`rounded-full px-2 py-0.5 text-xs font-semibold ${
                                            facilityType.is_active
                                                ? 'bg-green-100 text-[#15803D]'
                                                : 'bg-slate-200 text-[#475569]'
                                        }`}
                                    >
                                        {facilityType.is_active
                                            ? 'Aktif'
                                            : 'Diarsipkan'}
                                    </span>
                                </div>
                                <div className="mt-3 flex gap-2">
                                    <Link
                                        href={route(
                                            'admin.facility-types.edit',
                                            facilityType.id,
                                        )}
                                        className="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs font-medium text-[#0F172A]"
                                    >
                                        Edit
                                    </Link>
                                    {facilityType.is_active && (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                archive(facilityType)
                                            }
                                            className="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-[#B91C1C]"
                                        >
                                            Arsipkan
                                        </button>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                </>
            )}
        </>
    );
}

AdminFacilityTypesIndex.layout = renderAppLayout;
