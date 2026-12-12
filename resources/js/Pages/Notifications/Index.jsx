import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function NotificationsIndex({
    notifications,
    unreadCount = 0,
    filters = { unread: false },
}) {
    const [busyId, setBusyId] = useState(null);
    const [markingAll, setMarkingAll] = useState(false);

    const items = notifications?.data ?? [];
    const links = notifications?.links ?? [];

    const setFilter = (onlyUnread) => {
        router.get(
            route('notifications.index'),
            onlyUnread ? { unread: 1 } : {},
            {
                only: ['notifications', 'unreadCount', 'filters'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const handleMarkRead = (id) => {
        if (busyId !== null) {
            return;
        }

        setBusyId(id);
        router.post(
            route('notifications.read', id),
            {},
            {
                preserveScroll: true,
                onFinish: () => setBusyId(null),
            },
        );
    };

    const handleMarkAllRead = () => {
        if (markingAll) {
            return;
        }

        setMarkingAll(true);
        router.post(
            route('notifications.read-all'),
            {},
            {
                preserveScroll: true,
                onFinish: () => setMarkingAll(false),
            },
        );
    };

    return (
        <>
            <Head title="Notifikasi" />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold text-[#0F172A]">
                        Notifikasi
                    </h1>
                    <p className="mt-1 text-sm text-[#475569]">
                        Pembaruan status reservasi, persetujuan, dan pengingat
                        jadwal Anda.
                    </p>
                </div>

                {unreadCount > 0 && (
                    <button
                        type="button"
                        disabled={markingAll}
                        onClick={handleMarkAllRead}
                        className="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-sm font-semibold text-[#1D4ED8] transition hover:bg-blue-50 disabled:opacity-60"
                    >
                        {markingAll
                            ? 'Menandai…'
                            : `Tandai semua dibaca (${unreadCount})`}
                    </button>
                )}
            </div>

            <div className="mt-5 flex gap-2">
                <button
                    type="button"
                    onClick={() => setFilter(false)}
                    className={`rounded-full px-4 py-2 text-xs font-semibold transition sm:text-sm ${
                        !filters.unread
                            ? 'bg-[#1D4ED8] text-white shadow-sm'
                            : 'border border-[#E2E8F0] bg-white text-[#475569] hover:bg-slate-50'
                    }`}
                >
                    Semua
                </button>
                <button
                    type="button"
                    onClick={() => setFilter(true)}
                    className={`rounded-full px-4 py-2 text-xs font-semibold transition sm:text-sm ${
                        filters.unread
                            ? 'bg-[#1D4ED8] text-white shadow-sm'
                            : 'border border-[#E2E8F0] bg-white text-[#475569] hover:bg-slate-50'
                    }`}
                >
                    Belum dibaca ({unreadCount})
                </button>
            </div>

            {items.length === 0 ? (
                <div className="mt-6 rounded-2xl border border-dashed border-[#E2E8F0] bg-white p-10 text-center">
                    <p className="text-base font-bold text-[#0F172A]">
                        {filters.unread
                            ? 'Tidak ada notifikasi yang belum dibaca'
                            : 'Belum ada notifikasi'}
                    </p>
                    <p className="mt-1 text-sm text-[#475569]">
                        Notifikasi akan muncul otomatis saat Anda membuat,
                        membatalkan, atau menerima status reservasi.
                    </p>
                </div>
            ) : (
                <ul className="mt-6 space-y-3">
                    {items.map((item) => (
                        <li
                            key={item.id}
                            className={`cv-auto rounded-2xl border p-4 shadow-sm transition-colors ${
                                item.is_read
                                    ? 'border-[#E2E8F0] bg-white'
                                    : 'border-blue-200 bg-blue-50/40'
                            }`}
                        >
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        {!item.is_read && (
                                            <span className="inline-block h-2 w-2 rounded-full bg-[#1D4ED8]" />
                                        )}
                                        <h2 className="text-sm font-bold text-[#0F172A]">
                                            {item.title}
                                        </h2>
                                        <span className="text-xs text-[#475569]">
                                            · {item.created_at_local}
                                        </span>
                                    </div>
                                    <p className="text-sm text-[#475569]">
                                        {item.body}
                                    </p>
                                </div>

                                <div className="flex flex-wrap items-center gap-2">
                                    {item.url && (
                                        <Link
                                            href={item.url}
                                            prefetch
                                            className="rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-semibold text-[#1D4ED8] hover:bg-blue-50"
                                        >
                                            Lihat Detail
                                        </Link>
                                    )}
                                    {!item.is_read && (
                                        <button
                                            type="button"
                                            disabled={busyId === item.id}
                                            onClick={() =>
                                                handleMarkRead(item.id)
                                            }
                                            className="rounded-lg bg-[#0F172A] px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-60"
                                        >
                                            {busyId === item.id
                                                ? 'Menyimpan…'
                                                : 'Tandai dibaca'}
                                        </button>
                                    )}
                                </div>
                            </div>
                        </li>
                    ))}
                </ul>
            )}

            {links.length > 3 && (
                <nav
                    aria-label="Navigasi halaman notifikasi"
                    className="mt-5 flex flex-wrap items-center justify-center gap-1"
                >
                    {links.map((link, index) => (
                        <Link
                            key={index}
                            href={link.url ?? '#'}
                            only={['notifications', 'unreadCount', 'filters']}
                            preserveState
                            preserveScroll
                            className={`rounded-lg px-3 py-1.5 text-xs font-semibold ${
                                link.active
                                    ? 'bg-[#1D4ED8] text-white'
                                    : link.url
                                      ? 'border border-[#E2E8F0] bg-white text-[#475569] hover:bg-slate-50'
                                      : 'cursor-not-allowed text-slate-300'
                            }`}
                        >
                            {link.label
                                .replace(/&laquo;/g, '«')
                                .replace(/&raquo;/g, '»')}
                        </Link>
                    ))}
                </nav>
            )}
        </>
    );
}

NotificationsIndex.layout = renderAppLayout;
