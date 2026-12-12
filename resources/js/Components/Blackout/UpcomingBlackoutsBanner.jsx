/**
 * Panel jadwal penutupan/blackout mendatang untuk halaman publik.
 *
 * Hanya dirender bila ada blackout yang sedang berlangsung atau mendatang;
 * daftar maksimal lima entri terdekat sudah disiapkan oleh service.
 */
export default function UpcomingBlackoutsBanner({
    blackouts = [],
    resourceLabel = 'fasilitas',
}) {
    if (!Array.isArray(blackouts) || blackouts.length === 0) {
        return null;
    }

    return (
        <section
            aria-label="Jadwal penutupan mendatang"
            className="mb-6 rounded-2xl border border-amber-200 bg-amber-50/70 px-4 py-3.5 text-sm text-amber-950 sm:px-5"
        >
            <div className="flex items-start gap-3">
                <svg
                    aria-hidden="true"
                    className="mt-0.5 h-5 w-5 shrink-0 text-[#B45309]"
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
                <div className="min-w-0 flex-1">
                    <h2 className="font-semibold text-[#B45309]">
                        Jadwal Penutupan / Blackout Mendatang
                    </h2>
                    <p className="mt-0.5 text-xs leading-relaxed text-amber-800">
                        Pemesanan {resourceLabel} tidak tersedia pada rentang
                        waktu berikut.
                    </p>

                    <ul className="mt-3 space-y-2">
                        {blackouts.map((blackout) => (
                            <li
                                key={blackout.id}
                                className="rounded-xl border border-amber-200/80 bg-white/70 px-3 py-2.5"
                            >
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="text-xs font-bold text-[#0F172A]">
                                        {blackout.title}
                                    </span>
                                    {blackout.is_ongoing && (
                                        <span className="inline-flex items-center rounded-full bg-red-600 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">
                                            Sedang Berlangsung
                                        </span>
                                    )}
                                </div>
                                <p className="mt-1 text-xs font-semibold text-[#92400E]">
                                    {blackout.date_range_label}
                                </p>
                                {blackout.reason && (
                                    <p className="mt-0.5 text-xs leading-relaxed text-[#475569]">
                                        {blackout.reason}
                                    </p>
                                )}
                            </li>
                        ))}
                    </ul>
                </div>
            </div>
        </section>
    );
}
