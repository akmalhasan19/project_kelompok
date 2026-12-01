/**
 * Badge status reservasi terpusat: selalu memadukan warna WCAG AA, ikon, dan label teks.
 */
const STATUS_CONFIG = {
    draft: {
        label: 'Draft',
        classes: 'border-slate-300 bg-slate-100 text-[#334155]',
        icon: 'M12 6v6l4 2',
    },
    pending: {
        label: 'Menunggu persetujuan',
        classes: 'border-amber-300 bg-amber-50 text-[#92400E]',
        icon: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
    },
    approved: {
        label: 'Disetujui',
        classes: 'border-teal-300 bg-teal-50 text-[#0F766E]',
        icon: 'M5 13l4 4L19 7',
    },
    checked_in: {
        label: 'Check-in',
        classes: 'border-indigo-300 bg-indigo-50 text-indigo-800',
        icon: 'M9 12l2 2 4-4m5 2a9 9 0 11-18 0 9 9 0 0118 0z',
    },
    completed: {
        label: 'Selesai',
        classes: 'border-green-300 bg-green-50 text-[#15803D]',
        icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
    },
    rejected: {
        label: 'Ditolak',
        classes: 'border-red-300 bg-red-50 text-[#B91C1C]',
        icon: 'M6 18L18 6M6 6l12 12',
    },
    cancelled: {
        label: 'Dibatalkan',
        classes: 'border-slate-300 bg-slate-100 text-[#475569]',
        icon: 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636',
    },
    expired: {
        label: 'Kedaluwarsa',
        classes: 'border-orange-300 bg-orange-50 text-[#9A3412]',
        icon: 'M12 8v4m0 4h.01M12 2a10 10 0 100 20 10 10 0 000-20z',
    },
    no_show: {
        label: 'Tidak hadir',
        classes: 'border-red-300 bg-red-50 text-[#991B1B]',
        icon: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
    },
};

export default function BadgeStatus({ status, label, className = '' }) {
    const config = STATUS_CONFIG[status] ?? {
        label: label ?? status ?? 'Tidak diketahui',
        classes: 'border-slate-300 bg-slate-100 text-[#334155]',
        icon: 'M12 8v4m0 4h.01',
    };

    return (
        <span
            className={`inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold leading-5 ${config.classes} ${className}`}
        >
            <svg
                aria-hidden="true"
                className="h-3.5 w-3.5 shrink-0"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2.2"
                strokeLinecap="round"
                strokeLinejoin="round"
            >
                <path d={config.icon} />
            </svg>
            <span>{label ?? config.label}</span>
        </span>
    );
}
