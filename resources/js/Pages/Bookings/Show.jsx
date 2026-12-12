import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { Suspense, lazy, useState } from 'react';

const CancelReservationModal = lazy(
    () => import('@/Components/Booking/CancelReservationModal'),
);
const CanteenQrPassCard = lazy(
    () => import('@/Components/Booking/CanteenQrPassCard'),
);

const STATUS_BADGE_MAP = {
    pending: {
        label: 'Menunggu Persetujuan',
        bg: 'bg-[#FEF3C7]',
        text: 'text-[#B45309]',
        dot: 'bg-[#F59E0B]',
    },
    approved: {
        label: 'Disetujui',
        bg: 'bg-[#DCFCE7]',
        text: 'text-[#15803D]',
        dot: 'bg-[#10B981]',
    },
    checked_in: {
        label: 'Sedang Berlangsung',
        bg: 'bg-[#DBEAFE]',
        text: 'text-[#1D4ED8]',
        dot: 'bg-[#2563EB]',
    },
    completed: {
        label: 'Selesai',
        bg: 'bg-[#D1FAE5]',
        text: 'text-[#047857]',
        dot: 'bg-[#10B981]',
    },
    cancelled: {
        label: 'Dibatalkan',
        bg: 'bg-slate-100',
        text: 'text-[#475569]',
        dot: 'bg-slate-400',
    },
    rejected: {
        label: 'Ditolak',
        bg: 'bg-red-50',
        text: 'text-[#B91C1C]',
        dot: 'bg-[#EF4444]',
    },
    expired: {
        label: 'Kedaluwarsa',
        bg: 'bg-orange-50',
        text: 'text-[#C2410C]',
        dot: 'bg-[#F97316]',
    },
    no_show: {
        label: 'Tidak Hadir',
        bg: 'bg-red-50',
        text: 'text-[#991B1B]',
        dot: 'bg-[#DC2626]',
    },
};

function StatusPill({ status, fallbackLabel }) {
    const cfg = STATUS_BADGE_MAP[status] ?? {
        label: fallbackLabel ?? status,
        bg: 'bg-slate-100',
        text: 'text-[#475569]',
        dot: 'bg-slate-400',
    };

    return (
        <span
            className={`inline-flex items-center gap-2 rounded-full px-3.5 py-1 text-sm font-semibold ${cfg.bg} ${cfg.text}`}
        >
            <span className={`h-2 w-2 rounded-full ${cfg.dot}`} />
            <span>{cfg.label}</span>
        </span>
    );
}

export default function BookingShow({
    reservation,
    histories = [],
    permissions = {},
}) {
    const [showCancelModal, setShowCancelModal] = useState(false);
    const [checkingIn, setCheckingIn] = useState(false);
    const [completing, setCompleting] = useState(false);
    const isRoom = reservation.resource_type === 'interval';
    const isCanteenBooking = reservation.resource_type === 'table_slot';
    const showQrPass =
        isCanteenBooking &&
        (reservation.status === 'approved' ||
            reservation.status === 'checked_in') &&
        Boolean(reservation.qr_pass?.payload);
    const formattedCode = reservation.code?.startsWith('#')
        ? reservation.code
        : `#${reservation.code}`;

    const handleCheckIn = () => {
        if (checkingIn) {
            return;
        }

        setCheckingIn(true);
        router.post(
            route('bookings.check-in', reservation.id),
            {},
            {
                preserveScroll: true,
                onFinish: () => setCheckingIn(false),
            },
        );
    };

    const handleComplete = () => {
        if (completing) {
            return;
        }

        setCompleting(true);
        router.post(
            route('bookings.complete', reservation.id),
            {},
            {
                preserveScroll: true,
                onFinish: () => setCompleting(false),
            },
        );
    };

    const showWaitingCheckInStep =
        reservation.status === 'approved' && !reservation.checked_in_at_local;

    return (
        <>
            <Head title={`Detail Reservasi ${formattedCode}`} />

            {/* Breadcrumb */}
            <nav
                aria-label="Breadcrumb"
                className="flex flex-wrap items-center gap-2 text-xs font-medium text-[#64748B] sm:text-sm"
            >
                <Link
                    href={route('home')}
                    aria-label="Beranda"
                    className="inline-flex items-center text-[#64748B] transition hover:text-[#1D4ED8]"
                >
                    <svg
                        aria-hidden="true"
                        className="h-4 w-4"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                    >
                        <path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V9.5z" />
                    </svg>
                </Link>
                <span aria-hidden="true" className="text-slate-300">
                    ›
                </span>
                <Link
                    href={route('bookings.index')}
                    prefetch
                    className="transition-colors hover:text-[#1D4ED8]"
                >
                    Booking Saya
                </Link>
                <span aria-hidden="true" className="text-slate-300">
                    ›
                </span>
                <span className="font-semibold text-[#0F172A]">
                    Detail Reservasi
                </span>
            </nav>

            {/* Title & Top Action Bar */}
            <div className="mt-3">
                <h1 className="text-2xl font-bold tracking-tight text-[#0F172A] sm:text-[28px]">
                    Detail Reservasi {formattedCode}
                </h1>

                <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <div className="flex flex-wrap items-center gap-3">
                        <StatusPill
                            status={reservation.status}
                            fallbackLabel={reservation.status_label}
                        />
                        {reservation.status === 'pending' &&
                            reservation.expires_at_local && (
                                <span className="text-xs font-medium text-[#B45309]">
                                    Batas approval: {reservation.expires_at_local}
                                </span>
                            )}
                    </div>

                    <div className="flex flex-wrap items-center gap-2.5">
                        {permissions.can_download_calendar && (
                            <a
                                href={route('bookings.calendar', reservation.id)}
                                className="inline-flex items-center gap-2 rounded-xl border border-[#E2E8F0] bg-white px-4 py-2.5 text-sm font-semibold text-[#0F172A] shadow-sm transition hover:bg-slate-50"
                            >
                                <svg
                                    aria-hidden="true"
                                    focusable="false"
                                    className="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <rect
                                        x="3"
                                        y="4"
                                        width="18"
                                        height="18"
                                        rx="2"
                                    />
                                    <path d="M16 2v4M8 2v4M3 10h18" />
                                </svg>
                                <span>Tambah ke Kalender</span>
                            </a>
                        )}

                        {permissions.can_print_pass && (
                            <Link
                                href={route('bookings.pass', reservation.id)}
                                className="inline-flex items-center gap-2 rounded-xl border border-[#E2E8F0] bg-white px-4 py-2.5 text-sm font-semibold text-[#0F172A] shadow-sm transition-colors hover:bg-slate-50"
                            >
                                <svg
                                    aria-hidden="true"
                                    focusable="false"
                                    className="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <polyline points="6 9 6 2 18 2 18 9" />
                                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                                    <rect x="6" y="14" width="12" height="8" />
                                </svg>
                                <span>Cetak Bukti</span>
                            </Link>
                        )}

                        {permissions.can_check_in && (
                            <button
                                type="button"
                                disabled={checkingIn}
                                onClick={handleCheckIn}
                                className="inline-flex items-center gap-2 rounded-xl bg-[#1D4ED8] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF] disabled:opacity-60"
                            >
                                <svg
                                    aria-hidden="true"
                                    className="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2.2"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                    <polyline points="22 4 12 14.01 9 11.01" />
                                </svg>
                                <span>
                                    {checkingIn
                                        ? 'Memproses Check-in…'
                                        : 'Check-in Sekarang'}
                                </span>
                            </button>
                        )}

                        {permissions.can_complete && (
                            <button
                                type="button"
                                disabled={completing}
                                onClick={handleComplete}
                                className="inline-flex items-center gap-2 rounded-xl bg-[#1D4ED8] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF] disabled:opacity-60"
                            >
                                <svg
                                    aria-hidden="true"
                                    className="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2.2"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                    <polyline points="22 4 12 14.01 9 11.01" />
                                </svg>
                                <span>
                                    {completing
                                        ? 'Memproses Penyelesaian…'
                                        : 'Selesai Sekarang'}
                                </span>
                            </button>
                        )}

                        {permissions.can_reschedule && (
                            <Link
                                href={route('bookings.reschedule', reservation.id)}
                                prefetch
                                className="inline-flex items-center gap-2 rounded-xl border border-[#E2E8F0] bg-white px-4 py-2.5 text-sm font-semibold text-[#0F172A] shadow-sm transition-colors hover:bg-slate-50"
                            >
                                <svg
                                    aria-hidden="true"
                                    focusable="false"
                                    className="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <circle cx="12" cy="12" r="10" />
                                    <polyline points="12 6 12 12 16 14" />
                                </svg>
                                <span>Ubah Jadwal</span>
                            </Link>
                        )}

                        {permissions.can_cancel && (
                            <button
                                type="button"
                                onClick={() => setShowCancelModal(true)}
                                className="inline-flex items-center justify-center rounded-xl border border-red-200 bg-white px-4 py-2.5 text-sm font-semibold text-[#B91C1C] transition hover:bg-red-50"
                            >
                                {permissions.is_force_cancel
                                    ? 'Force-Cancel Reservasi (Admin)'
                                    : 'Batalkan Reservasi'}
                            </button>
                        )}
                    </div>
                </div>
            </div>

            {/* Main 2-Column Layout */}
            <div className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[1.15fr_1fr]">
                {/* Left Column: Detail Info Card */}
                <section className="flex flex-col justify-between rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
                    <div className="divide-y divide-[#F1F5F9]">
                        {/* Fasilitas / Kantin */}
                        <div className="flex items-start gap-4 pb-4">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 text-[#1D4ED8]">
                                {isRoom ? (
                                    <svg
                                        aria-hidden="true"
                                        className="h-5 w-5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <path d="M3 21h18" />
                                        <path d="M5 21V7l8-4v18" />
                                        <path d="M19 21V11l-6-4" />
                                    </svg>
                                ) : (
                                    <svg
                                        aria-hidden="true"
                                        className="h-5 w-5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
                                        <path d="M7 2v20" />
                                        <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
                                    </svg>
                                )}
                            </div>
                            <div className="min-w-0 flex-1">
                                <p className="text-xs font-medium text-[#64748B]">
                                    {isRoom ? 'Fasilitas' : 'Kantin & Meja'}
                                </p>
                                <p className="mt-0.5 text-base font-bold text-[#0F172A]">
                                    {reservation.resource_name}
                                </p>
                                {reservation.location && (
                                    <p className="mt-0.5 text-sm text-[#475569]">
                                        {reservation.location}
                                    </p>
                                )}
                                {isRoom && reservation.facility && (
                                    <p className="mt-1 text-xs text-[#64748B]">
                                        Kode: {reservation.facility.code}
                                        {reservation.facility.type
                                            ? ` · ${reservation.facility.type}`
                                            : ''}
                                        {` · Kapasitas maks ${reservation.facility.capacity} orang`}
                                    </p>
                                )}
                                {!isRoom && reservation.canteen && (
                                    <p className="mt-1 text-xs text-[#64748B]">
                                        Meja {reservation.canteen.table_code} (
                                        {reservation.canteen.seat_count} kursi)
                                        {reservation.canteen.zone
                                            ? ` · ${reservation.canteen.zone}`
                                            : ''}
                                    </p>
                                )}
                            </div>
                        </div>

                        {/* Tanggal & Waktu */}
                        <div className="flex items-start gap-4 py-4">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 text-[#1D4ED8]">
                                <svg
                                    aria-hidden="true"
                                    className="h-5 w-5"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <rect
                                        x="3"
                                        y="4"
                                        width="18"
                                        height="18"
                                        rx="2"
                                    />
                                    <path d="M16 2v4M8 2v4M3 10h18" />
                                </svg>
                            </div>
                            <div>
                                <p className="text-xs font-medium text-[#64748B]">
                                    Tanggal &amp; Waktu
                                </p>
                                <p className="mt-0.5 text-base font-bold text-[#0F172A]">
                                    {reservation.service_date_full_label ??
                                        reservation.service_date_label}
                                </p>
                                <p className="mt-0.5 text-sm text-[#475569]">
                                    {reservation.time_range_label}
                                    {reservation.duration_label
                                        ? ` (${reservation.duration_label})`
                                        : ''}
                                </p>
                            </div>
                        </div>

                        {/* Tujuan Kegiatan */}
                        <div className="flex items-start gap-4 py-4">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 text-[#1D4ED8]">
                                <svg
                                    aria-hidden="true"
                                    className="h-5 w-5"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <circle cx="12" cy="12" r="10" />
                                    <circle cx="12" cy="12" r="6" />
                                    <circle cx="12" cy="12" r="2" />
                                </svg>
                            </div>
                            <div>
                                <p className="text-xs font-medium text-[#64748B]">
                                    Tujuan Kegiatan
                                </p>
                                <p className="mt-0.5 text-base font-bold text-[#0F172A]">
                                    {reservation.purpose ||
                                        'Reservasi fasilitas kampus'}
                                </p>
                            </div>
                        </div>

                        {/* Kontak & Peserta */}
                        <div
                            className={`flex items-start gap-4 ${reservation.attachment ? 'py-4' : 'pt-4'}`}
                        >
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 text-[#1D4ED8]">
                                <svg
                                    aria-hidden="true"
                                    className="h-5 w-5"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                    <circle cx="9" cy="7" r="4" />
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                </svg>
                            </div>
                            <div>
                                <p className="text-xs font-medium text-[#64748B]">
                                    Kontak &amp; Peserta
                                </p>
                                <p className="mt-0.5 text-base font-bold text-[#0F172A]">
                                    {reservation.contact_phone ||
                                        reservation.contact_name ||
                                        '—'}
                                </p>
                                <p className="mt-0.5 text-xs text-[#475569]">
                                    {reservation.contact_name
                                        ? `${reservation.contact_name} · `
                                        : ''}
                                    {reservation.participant_count} orang
                                </p>
                            </div>
                        </div>

                        {/* Dokumen Pendukung */}
                        {reservation.attachment && (
                            <div className="flex items-start gap-4 pt-4">
                                <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 text-[#1D4ED8]">
                                    <svg
                                        aria-hidden="true"
                                        className="h-5 w-5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    >
                                        <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                                        <rect
                                            x="8"
                                            y="2"
                                            width="8"
                                            height="4"
                                            rx="1"
                                        />
                                    </svg>
                                </div>
                                <div className="min-w-0 flex-1">
                                    <p className="text-xs font-medium text-[#64748B]">
                                        Dokumen Pendukung
                                    </p>
                                    <p
                                        className="mt-0.5 truncate text-base font-bold text-[#0F172A]"
                                        title={reservation.attachment.name}
                                    >
                                        {reservation.attachment.name}
                                    </p>
                                    <p className="mt-0.5 text-sm text-[#475569]">
                                        {reservation.attachment.is_pdf
                                            ? 'PDF'
                                            : 'Gambar'}
                                        {reservation.attachment.size_label
                                            ? ` · ${reservation.attachment.size_label}`
                                            : ''}
                                    </p>
                                    <div className="mt-2 flex flex-wrap items-center gap-2">
                                        <a
                                            href={
                                                reservation.attachment
                                                    .preview_url
                                            }
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="inline-flex items-center gap-1.5 rounded-lg bg-[#1D4ED8] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#1E40AF]"
                                        >
                                            <svg
                                                aria-hidden="true"
                                                className="h-3.5 w-3.5"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="2"
                                                strokeLinecap="round"
                                                strokeLinejoin="round"
                                            >
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>
                                            <span>Lihat</span>
                                        </a>
                                        <a
                                            href={
                                                reservation.attachment
                                                    .download_url
                                            }
                                            className="inline-flex items-center gap-1.5 rounded-lg border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-semibold text-[#0F172A] transition hover:bg-slate-50"
                                        >
                                            <svg
                                                aria-hidden="true"
                                                className="h-3.5 w-3.5"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="2"
                                                strokeLinecap="round"
                                                strokeLinejoin="round"
                                            >
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                                <polyline points="7 10 12 15 17 10" />
                                                <line
                                                    x1="12"
                                                    y1="15"
                                                    x2="12"
                                                    y2="3"
                                                />
                                            </svg>
                                            <span>Unduh</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        )}
                    </div>

                    {/* Bottom Info / Status Banner */}
                    <div className="mt-5 space-y-3">
                        {reservation.checked_in_at_local && (
                            <div className="flex items-start gap-3 rounded-xl border border-indigo-200 bg-indigo-50/80 p-4 text-sm text-indigo-900">
                                <svg
                                    aria-hidden="true"
                                    className="mt-0.5 h-5 w-5 shrink-0 text-indigo-600"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                    <polyline points="22 4 12 14.01 9 11.01" />
                                </svg>
                                <div>
                                    <p className="font-semibold">
                                        Sudah Check-in
                                    </p>
                                    <p className="mt-0.5 text-xs text-indigo-700">
                                        Dicatat pada{' '}
                                        {reservation.checked_in_at_local}
                                    </p>
                                </div>
                            </div>
                        )}

                        {!permissions.can_check_in &&
                            permissions.check_in_blocked_reason && (
                                <div className="flex items-start gap-3 rounded-xl border border-blue-100 bg-blue-50/70 p-4 text-sm text-[#1E3A8A]">
                                    <svg
                                        aria-hidden="true"
                                        className="mt-0.5 h-5 w-5 shrink-0 text-[#1D4ED8]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <circle cx="12" cy="12" r="10" />
                                        <polyline points="12 6 12 12 16 14" />
                                    </svg>
                                    <div>
                                        <p className="font-semibold text-[#1D4ED8]">
                                            Status Check-in
                                        </p>
                                        <p className="mt-0.5 text-xs text-[#475569]">
                                            {
                                                permissions.check_in_blocked_reason
                                            }
                                        </p>
                                    </div>
                                </div>
                            )}

                        {!permissions.can_complete &&
                            permissions.complete_blocked_reason && (
                                <div className="flex items-start gap-3 rounded-xl border border-blue-100 bg-blue-50/70 p-4 text-sm text-[#1E3A8A]">
                                    <svg
                                        aria-hidden="true"
                                        className="mt-0.5 h-5 w-5 shrink-0 text-[#1D4ED8]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <circle cx="12" cy="12" r="10" />
                                        <polyline points="12 6 12 12 16 14" />
                                    </svg>
                                    <div>
                                        <p className="font-semibold text-[#1D4ED8]">
                                            Status Penyelesaian
                                        </p>
                                        <p className="mt-0.5 text-xs text-[#475569]">
                                            {
                                                permissions.complete_blocked_reason
                                            }
                                        </p>
                                    </div>
                                </div>
                            )}

                        {reservation.cancellation_reason && (
                            <div className="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm">
                                <p className="text-xs font-semibold text-[#475569]">
                                    Alasan pembatalan
                                    {reservation.cancelled_at_local
                                        ? ` (${reservation.cancelled_at_local})`
                                        : ''}
                                </p>
                                <p className="mt-1 text-[#0F172A]">
                                    {reservation.cancellation_reason}
                                </p>
                            </div>
                        )}

                        {reservation.rejection_reason && (
                            <div className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm">
                                <p className="text-xs font-semibold text-[#B91C1C]">
                                    Alasan penolakan
                                </p>
                                <p className="mt-1 text-[#0F172A]">
                                    {reservation.rejection_reason}
                                </p>
                            </div>
                        )}

                        {!reservation.checked_in_at_local &&
                            !permissions.check_in_blocked_reason &&
                            !reservation.cancellation_reason &&
                            !reservation.rejection_reason && (
                                <div className="flex items-start gap-3 rounded-xl border border-blue-100 bg-blue-50/70 p-4 text-xs text-[#475569]">
                                    <svg
                                        aria-hidden="true"
                                        className="mt-0.5 h-4 w-4 shrink-0 text-[#1D4ED8]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <circle cx="12" cy="12" r="10" />
                                        <line x1="12" y1="16" x2="12" y2="12" />
                                        <line
                                            x1="12"
                                            y1="8"
                                            x2="12.01"
                                            y2="8"
                                        />
                                    </svg>
                                    <p>
                                        Simpan kode{' '}
                                        <strong className="font-mono text-[#0F172A]">
                                            {formattedCode}
                                        </strong>{' '}
                                        sebagai bukti reservasi. Pembatalan
                                        diperbolehkan maksimal{' '}
                                        {permissions.cutoff_hours ?? 2} jam
                                        sebelum jadwal mulai.
                                    </p>
                                </div>
                            )}
                    </div>
                </section>

                {/* Right Column: QR Pass, Riwayat Status & Cover Photo */}
                <div className="space-y-5">
                    {showQrPass && (
                        <Suspense
                            fallback={
                                <div
                                    aria-busy="true"
                                    className="h-80 rounded-2xl border border-[#E2E8F0] bg-white p-6 motion-safe:animate-pulse"
                                />
                            }
                        >
                            <CanteenQrPassCard
                                reservation={reservation}
                                qrPass={reservation.qr_pass}
                            />
                        </Suspense>
                    )}

                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Riwayat Status
                        </h2>

                        {histories.length === 0 ? (
                            <p className="mt-4 text-sm text-[#64748B]">
                                Belum ada catatan riwayat status.
                            </p>
                        ) : (
                            <ol className="mt-5 space-y-5">
                                {histories.map((entry, idx) => {
                                    const hasNext =
                                        idx < histories.length - 1 ||
                                        showWaitingCheckInStep;
                                    const titleText =
                                        entry.from_status === null
                                            ? `Dibuat oleh ${entry.actor_name}`
                                            : `${entry.to_label} oleh ${entry.actor_name}`;

                                    return (
                                        <li
                                            key={entry.id}
                                            className="relative flex items-start gap-3.5"
                                        >
                                            {hasNext && (
                                                <span
                                                    aria-hidden="true"
                                                    className="absolute left-[11px] top-7 h-[calc(100%+4px)] w-0.5 bg-[#10B981]/40"
                                                />
                                            )}
                                            <span
                                                aria-hidden="true"
                                                className="relative z-10 mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#059669] text-white shadow-sm"
                                            >
                                                <svg
                                                    className="h-3.5 w-3.5"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    strokeWidth="3"
                                                    strokeLinecap="round"
                                                    strokeLinejoin="round"
                                                >
                                                    <polyline points="20 6 9 17 4 12" />
                                                </svg>
                                            </span>
                                            <div className="min-w-0 flex-1">
                                                <p className="text-sm font-bold text-[#0F172A]">
                                                    {titleText}
                                                </p>
                                                <p className="mt-0.5 text-xs text-[#64748B]">
                                                    {entry.created_at_local}
                                                </p>
                                                {entry.reason && (
                                                    <p className="mt-1 rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs text-[#475569]">
                                                        {entry.reason}
                                                    </p>
                                                )}
                                            </div>
                                        </li>
                                    );
                                })}

                                {showWaitingCheckInStep && (
                                    <li className="relative flex items-start gap-3.5">
                                        <span
                                            aria-hidden="true"
                                            className="relative z-10 mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border-2 border-[#1D4ED8] bg-white"
                                        >
                                            <span className="h-2 w-2 rounded-full bg-[#1D4ED8]" />
                                        </span>
                                        <div className="min-w-0 flex-1">
                                            <p className="text-sm font-bold text-[#0F172A]">
                                                Menunggu Check-in
                                            </p>
                                            <p className="mt-0.5 text-xs text-[#64748B]">
                                                {isRoom
                                                    ? 'Check-in dapat dilakukan mulai 30 menit sebelum jadwal.'
                                                    : 'Tunjukkan QR Code ke penjaga kantin atau alat scanner di kantin mulai 30 menit sebelum jadwal.'}
                                            </p>
                                        </div>
                                    </li>
                                )}
                            </ol>
                        )}
                    </section>

                    {/* Facility / Canteen Photo Card */}
                    <section className="overflow-hidden rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
                        {reservation.cover_url ? (
                            <img
                                src={reservation.cover_url}
                                alt={reservation.resource_name}
                                loading="lazy"
                                decoding="async"
                                className="h-52 w-full object-cover"
                            />
                        ) : (
                            <div
                                className={`flex h-44 w-full flex-col items-center justify-center gap-2 p-6 text-center ${
                                    isRoom
                                        ? 'bg-gradient-to-br from-slate-100 via-blue-50 to-slate-100 text-[#1D4ED8]/60'
                                        : 'bg-gradient-to-br from-emerald-50 via-teal-50 to-slate-100 text-[#0F766E]/60'
                                }`}
                            >
                                {isRoom ? (
                                    <svg
                                        aria-hidden="true"
                                        className="h-12 w-12"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.5"
                                    >
                                        <path d="M3 21h18" />
                                        <path d="M5 21V7l8-4v18" />
                                        <path d="M19 21V11l-6-4" />
                                    </svg>
                                ) : (
                                    <svg
                                        aria-hidden="true"
                                        className="h-12 w-12"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.5"
                                    >
                                        <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
                                        <path d="M7 2v20" />
                                        <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
                                    </svg>
                                )}
                                <p className="text-sm font-semibold text-[#0F172A]">
                                    {reservation.resource_name}
                                </p>
                                {reservation.location && (
                                    <p className="text-xs text-[#64748B]">
                                        {reservation.location}
                                    </p>
                                )}
                            </div>
                        )}
                    </section>
                </div>
            </div>

            {showCancelModal && (
                <Suspense fallback={null}>
                    <CancelReservationModal
                        reservation={reservation}
                        show={showCancelModal}
                        isForceCancel={Boolean(permissions.is_force_cancel)}
                        onClose={() => setShowCancelModal(false)}
                    />
                </Suspense>
            )}
        </>
    );
}

BookingShow.layout = renderAppLayout;
