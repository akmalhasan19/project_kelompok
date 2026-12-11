import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';

export default function AdminCanteensIndex({ canteens }) {
    const archive = (canteen) => {
        if (
            !window.confirm(
                `Arsipkan ${canteen.name}? Kantin akan disembunyikan dari katalog publik.`,
            )
        ) {
            return;
        }

        router.post(
            route('admin.canteens.archive', canteen.id),
            {},
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Master Kantin" />

            <div className="mb-5 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold text-[#0F172A]">
                        Master Kantin
                    </h1>
                    <p className="mt-1 text-sm text-[#475569]">
                        Kelola kantin, meja, kapasitas kursi, dan slot waktu.
                    </p>
                </div>
                <Link
                    href={route('admin.canteens.create')}
                    className="rounded-lg bg-[#1D4ED8] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1E40AF]"
                >
                    + Kantin baru
                </Link>
            </div>

            {canteens.length === 0 ? (
                <div className="rounded-2xl border border-dashed border-[#E2E8F0] bg-white p-8 text-center">
                    <p className="text-base font-semibold text-[#0F172A]">
                        Belum ada kantin
                    </p>
                    <p className="mt-1 text-sm text-[#475569]">
                        Tambahkan kantin pertama, lalu isi meja dan slot
                        waktunya.
                    </p>
                    <Link
                        href={route('admin.canteens.create')}
                        className="mt-4 inline-block rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-medium text-white hover:bg-[#1E40AF]"
                    >
                        Tambah kantin
                    </Link>
                </div>
            ) : (
                <>
                    <div className="hidden overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm md:block">
                        <table className="min-w-full divide-y divide-[#E2E8F0] text-sm">
                            <thead className="bg-[#F8FAFC] text-left text-xs font-semibold uppercase tracking-wide text-[#475569]">
                                <tr>
                                    <th scope="col" className="px-4 py-3">
                                        Kantin
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        Lokasi
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        Jam
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        Meja
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        Slot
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
                                {canteens.map((canteen) => (
                                    <tr key={canteen.id}>
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-[#0F172A]">
                                                {canteen.name}
                                            </p>
                                            <p className="text-xs text-[#475569]">
                                                {canteen.code}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 text-[#475569]">
                                            {canteen.location ?? '—'}
                                        </td>
                                        <td className="px-4 py-3 text-[#475569]">
                                            {canteen.open_time}–{canteen.close_time}
                                        </td>
                                        <td className="px-4 py-3 text-[#475569]">
                                            {canteen.active_tables_count}/
                                            {canteen.tables_count} aktif
                                        </td>
                                        <td className="px-4 py-3 text-[#475569]">
                                            {canteen.active_slots_count}/
                                            {canteen.slots_count} aktif
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                                    canteen.is_active
                                                        ? 'bg-green-100 text-[#15803D]'
                                                        : 'bg-slate-200 text-[#475569]'
                                                }`}
                                            >
                                                {canteen.is_active
                                                    ? 'Aktif'
                                                    : 'Diarsipkan'}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex items-center justify-end gap-2">
                                                <Link
                                                    href={route(
                                                        'admin.canteens.edit',
                                                        canteen.id,
                                                    )}
                                                    className="rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs font-medium text-[#0F172A] hover:bg-slate-50"
                                                >
                                                    Edit
                                                </Link>
                                                {canteen.is_active && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            archive(canteen)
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
                        {canteens.map((canteen) => (
                            <li
                                key={canteen.id}
                                className="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm"
                            >
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <p className="font-semibold text-[#0F172A]">
                                            {canteen.name}
                                        </p>
                                        <p className="text-xs text-[#475569]">
                                            {canteen.code} ·{' '}
                                            {canteen.location ?? '—'}
                                        </p>
                                        <p className="mt-1 text-xs text-[#475569]">
                                            {canteen.open_time}–
                                            {canteen.close_time} ·{' '}
                                            {canteen.tables_count} meja ·{' '}
                                            {canteen.slots_count} slot
                                        </p>
                                    </div>
                                    <span
                                        className={`rounded-full px-2 py-0.5 text-xs font-semibold ${
                                            canteen.is_active
                                                ? 'bg-green-100 text-[#15803D]'
                                                : 'bg-slate-200 text-[#475569]'
                                        }`}
                                    >
                                        {canteen.is_active
                                            ? 'Aktif'
                                            : 'Diarsipkan'}
                                    </span>
                                </div>
                                <div className="mt-3 flex gap-2">
                                    <Link
                                        href={route(
                                            'admin.canteens.edit',
                                            canteen.id,
                                        )}
                                        className="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs font-medium text-[#0F172A]"
                                    >
                                        Edit
                                    </Link>
                                    {canteen.is_active && (
                                        <button
                                            type="button"
                                            onClick={() => archive(canteen)}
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

AdminCanteensIndex.layout = renderAppLayout;
