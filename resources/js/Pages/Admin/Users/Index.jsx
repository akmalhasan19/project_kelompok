import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

function paginationLabel(label) {
    return label
        .replace('&laquo;', '«')
        .replace('&raquo;', '»')
        .replace('Previous', 'Sebelumnya')
        .replace('Next', 'Berikutnya');
}

function roleBadge(role) {
    switch (role) {
        case 'Admin':
            return 'bg-purple-100 text-[#6D28D9]';
        case 'Manager':
            return 'bg-blue-100 text-[#1D4ED8]';
        case 'CanteenStaff':
            return 'bg-amber-100 text-[#B45309]';
        default:
            return 'bg-slate-200 text-[#475569]';
    }
}

export default function AdminUsersIndex({ users, filters }) {
    const [search, setSearch] = useState(filters.q ?? '');

    const applySearch = (event) => {
        event.preventDefault();

        router.get(
            route('admin.users.index'),
            { q: search },
            {
                only: ['users', 'filters'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const resetSearch = () => {
        setSearch('');
        router.get(
            route('admin.users.index'),
            {},
            {
                only: ['users', 'filters'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    return (
        <>
            <Head title="Pengguna" />

            <div className="mb-5">
                <h1 className="text-2xl font-bold text-[#0F172A]">Pengguna</h1>
                <p className="mt-1 text-sm text-[#475569]">
                    Kelola role pengguna dan penugasan manager ke fasilitas.
                    Akun Admin bersifat read-only di halaman ini.
                </p>
            </div>

            <form
                onSubmit={applySearch}
                className="mb-4 grid gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm"
            >
                <div>
                    <label
                        htmlFor="filter-q"
                        className="block text-xs font-semibold text-[#475569]"
                    >
                        Cari nama, email, atau NIM/NIP
                    </label>
                    <input
                        id="filter-q"
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    />
                </div>
                <div className="flex items-center gap-2">
                    <button
                        type="submit"
                        className="rounded-lg bg-[#0F172A] px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
                    >
                        Cari
                    </button>
                    <button
                        type="button"
                        onClick={resetSearch}
                        className="rounded-lg border border-[#E2E8F0] px-4 py-2 text-sm font-medium text-[#475569] hover:bg-slate-50"
                    >
                        Reset
                    </button>
                </div>
            </form>

            {users.data.length === 0 ? (
                <div className="rounded-2xl border border-dashed border-[#E2E8F0] bg-white p-8 text-center">
                    <p className="text-base font-semibold text-[#0F172A]">
                        Tidak ada pengguna yang cocok
                    </p>
                    <p className="mt-1 text-sm text-[#475569]">
                        Ubah kata pencarian yang dipakai.
                    </p>
                </div>
            ) : (
                <>
                    <div className="hidden overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm md:block">
                        <table className="min-w-full divide-y divide-[#E2E8F0] text-sm">
                            <thead className="bg-[#F8FAFC] text-left text-xs font-semibold uppercase tracking-wide text-[#475569]">
                                <tr>
                                    <th scope="col" className="px-4 py-3">
                                        Pengguna
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        NIM/NIP
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        Role
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        Fasilitas
                                    </th>
                                    <th scope="col" className="px-4 py-3">
                                        No-Show 30 hr
                                    </th>
                                    <th scope="col" className="px-4 py-3 text-right">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#E2E8F0]">
                                {users.data.map((user) => (
                                    <tr key={user.id}>
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-[#0F172A]">
                                                {user.name}
                                            </p>
                                            <p className="text-xs text-[#475569]">
                                                {user.email}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 text-[#475569]">
                                            {user.nim_nip ?? '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${roleBadge(user.role)}`}
                                            >
                                                {user.role ?? 'Tanpa role'}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-[#475569]">
                                            {user.managed_facilities_count} fasilitas
                                        </td>
                                        <td className="px-4 py-3">
                                            <span className="text-[#475569]">
                                                {user.recent_no_show_count ?? 0}
                                            </span>
                                            {user.is_restricted && (
                                                <span className="ml-2 rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-[#B91C1C]">
                                                    Cooldown
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex items-center justify-end">
                                                <Link
                                                    href={route('admin.users.edit', user.id)}
                                                    className="rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-xs font-medium text-[#0F172A] hover:bg-slate-50"
                                                >
                                                    {user.is_admin ? 'Lihat' : 'Ubah role'}
                                                </Link>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <ul className="space-y-3 md:hidden">
                        {users.data.map((user) => (
                            <li
                                key={user.id}
                                className="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm"
                            >
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <p className="font-semibold text-[#0F172A]">
                                            {user.name}
                                        </p>
                                        <p className="text-xs text-[#475569]">
                                            {user.email} · {user.nim_nip ?? '—'}
                                        </p>
                                        <p className="mt-1 text-xs text-[#475569]">
                                            {user.managed_facilities_count} fasilitas ter-assign
                                        </p>
                                        {(user.recent_no_show_count ?? 0) > 0 && (
                                            <p className="mt-1 text-xs text-[#475569]">
                                                No-show 30 hr:{' '}
                                                {user.recent_no_show_count}
                                                {user.is_restricted && (
                                                    <span className="ml-2 rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-[#B91C1C]">
                                                        Cooldown
                                                    </span>
                                                )}
                                            </p>
                                        )}
                                    </div>
                                    <span
                                        className={`rounded-full px-2 py-0.5 text-xs font-semibold ${roleBadge(user.role)}`}
                                    >
                                        {user.role ?? 'Tanpa role'}
                                    </span>
                                </div>
                                <div className="mt-3">
                                    <Link
                                        href={route('admin.users.edit', user.id)}
                                        className="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-xs font-medium text-[#0F172A]"
                                    >
                                        {user.is_admin ? 'Lihat' : 'Ubah role'}
                                    </Link>
                                </div>
                            </li>
                        ))}
                    </ul>

                    {users.links.length > 3 && (
                        <nav
                            aria-label="Pagination pengguna"
                            className="mt-5 flex flex-wrap items-center gap-1"
                        >
                            {users.links.map((link, index) =>
                                link.url ? (
                                    <Link
                                        key={index}
                                        href={link.url}
                                        only={['users', 'filters']}
                                        preserveState
                                        preserveScroll
                                        className={`rounded-lg border px-3 py-1.5 text-sm ${
                                            link.active
                                                ? 'border-[#1D4ED8] bg-[#1D4ED8] font-semibold text-white'
                                                : 'border-[#E2E8F0] bg-white text-[#0F172A] hover:bg-slate-50'
                                        }`}
                                    >
                                        {paginationLabel(link.label)}
                                    </Link>
                                ) : (
                                    <span
                                        key={index}
                                        className="rounded-lg border border-[#E2E8F0] px-3 py-1.5 text-sm text-slate-400"
                                    >
                                        {paginationLabel(link.label)}
                                    </span>
                                ),
                            )}
                        </nav>
                    )}
                </>
            )}
        </>
    );
}

AdminUsersIndex.layout = renderAppLayout;
