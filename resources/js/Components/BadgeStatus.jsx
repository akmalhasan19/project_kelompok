const STATUS_STYLES = {
    draft: {
        label: 'Draft',
        classes: 'border-slate-200 bg-slate-100 text-slate-700',
        dot: 'bg-slate-400',
    },
    pending: {
        label: 'Menunggu persetujuan',
        classes: 'border-amber-200 bg-amber-50 text-[#B45309]',
        dot: 'bg-amber-500',
    },
    approved: {
        label: 'Disetujui',
        classes: 'border-teal-200 bg-teal-50 text-[#0F766E]',
        dot: 'bg-teal-500',
    },
    checked_in: {
        label: 'Check-in',
        classes: 'border-indigo-200 bg-indigo-50 text-indigo-700',
        dot: 'bg-indigo-500',
    },
    completed: {
        label: 'Selesai',
        classes: 'border-green-200 bg-green-50 text-[#15803D]',
        dot: 'bg-green-600',
    },
    rejected: {
        label: 'Ditolak',
        classes: 'border-red-200 bg-red-50 text-[#B91C1C]',
        dot: 'bg-red-600',
    },
    cancelled: {
        label: 'Dibatalkan',
        classes: 'border-slate-200 bg-slate-100 text-slate-600',
        dot: 'bg-slate-500',
    },
    expired: {
        label: 'Kedaluwarsa',
        classes: 'border-orange-200 bg-orange-50 text-orange-700',
        dot: 'bg-orange-500',
    },
    no_show: {
        label: 'Tidak hadir',
        classes: 'border-red-200 bg-red-50/70 text-[#B91C1C]',
        dot: 'bg-red-400',
    },
};

export default function BadgeStatus({ status, label, className = '' }) {
    const config = STATUS_STYLES[status] ?? {
        label: label ?? status ?? 'Tidak diketahui',
        classes: 'border-slate-200 bg-slate-100 text-slate-700',
        dot: 'bg-slate-400',
    };

    return (
        <span
            className={`inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold ${config.classes} ${className}`}
        >
            <span
                aria-hidden="true"
                className={`h-1.5 w-1.5 rounded-full ${config.dot}`}
            />
            <span>{label ?? config.label}</span>
        </span>
    );
}
