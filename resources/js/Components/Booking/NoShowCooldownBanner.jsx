export default function NoShowCooldownBanner({
    noShowStatus = null,
    className = '',
    isDark = false,
}) {
    if (!noShowStatus) {
        return null;
    }

    const count = noShowStatus.recent_no_show_count ?? 0;
    const threshold = noShowStatus.threshold ?? 3;
    const windowDays = noShowStatus.window_days ?? 30;
    const cooldownDays = noShowStatus.cooldown_days ?? 7;

    if (noShowStatus.is_restricted) {
        return (
            <div
                role="alert"
                className={`flex items-start gap-3 rounded-2xl border px-4 py-3.5 text-sm ${
                    isDark
                        ? 'border-red-500/35 bg-red-950/40 text-red-100'
                        : 'border-red-200 bg-red-50 text-red-950'
                } ${className}`}
            >
                <svg
                    aria-hidden="true"
                    className={`mt-0.5 h-5 w-5 shrink-0 ${
                        isDark ? 'text-red-400' : 'text-[#B91C1C]'
                    }`}
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                >
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                    <line x1="12" y1="9" x2="12" y2="13" />
                    <line x1="12" y1="17" x2="12.01" y2="17" />
                </svg>
                <div>
                    <p
                        className={`font-semibold ${
                            isDark ? 'text-red-300' : 'text-[#B91C1C]'
                        }`}
                    >
                        Akun Anda sedang dibatasi membuat reservasi baru
                    </p>
                    <p
                        className={`mt-0.5 text-xs leading-relaxed ${
                            isDark ? 'text-red-200/85' : 'text-red-800'
                        }`}
                    >
                        Anda tercatat tidak hadir (no-show) {count} kali dalam{' '}
                        {windowDays} hari terakhir (batas {threshold} kali).
                        Pembatasan berlaku sampai{' '}
                        <strong>
                            {noShowStatus.restricted_until_local ?? '—'}
                        </strong>
                        . Selama masa ini, pembuatan reservasi ruangan dan
                        meja kantin dinonaktifkan.
                    </p>
                </div>
            </div>
        );
    }

    if (count > 0) {
        return (
            <div
                role="status"
                className={`flex items-start gap-3 rounded-2xl border px-4 py-3.5 text-sm ${
                    isDark
                        ? 'border-amber-500/35 bg-amber-950/40 text-amber-100'
                        : 'border-amber-200 bg-amber-50 text-amber-950'
                } ${className}`}
            >
                <svg
                    aria-hidden="true"
                    className={`mt-0.5 h-5 w-5 shrink-0 ${
                        isDark ? 'text-amber-400' : 'text-[#B45309]'
                    }`}
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                >
                    <circle cx="12" cy="12" r="10" />
                    <line x1="12" y1="16" x2="12" y2="12" />
                    <line x1="12" y1="8" x2="12.01" y2="8" />
                </svg>
                <div>
                    <p
                        className={`font-semibold ${
                            isDark ? 'text-amber-300' : 'text-[#B45309]'
                        }`}
                    >
                        Peringatan akuntabilitas no-show: {count} dari batas{' '}
                        {threshold} kali tidak hadir
                    </p>
                    <p
                        className={`mt-0.5 text-xs leading-relaxed ${
                            isDark ? 'text-amber-200/85' : 'text-amber-800'
                        }`}
                    >
                        Anda memiliki {count} no-show dalam {windowDays} hari
                        terakhir. Mencapai {threshold} kali no-show dalam
                        jendela tersebut akan memicu pembatasan membuat
                        reservasi baru selama {cooldownDays} hari.
                    </p>
                </div>
            </div>
        );
    }

    return null;
}
