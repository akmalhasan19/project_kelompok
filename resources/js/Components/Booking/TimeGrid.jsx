export default function TimeGrid({
    slots = [],
    loading = false,
    error = null,
    selectedStart = '',
    selectedEnd = '',
    onSelectSlot,
    onRetry,
}) {
    if (loading && slots.length === 0) {
        return (
            <div
                aria-busy="true"
                aria-label="Memuat ketersediaan slot"
                className="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-4"
            >
                {Array.from({ length: 8 }).map((_, index) => (
                    <div
                        key={index}
                        className="h-16 animate-pulse rounded-xl border border-[#E2E8F0] bg-slate-100"
                    />
                ))}
            </div>
        );
    }

    if (error) {
        return (
            <div
                role="alert"
                className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-[#B91C1C]"
            >
                <p className="font-semibold">Gagal memuat ketersediaan slot</p>
                <p className="mt-1">{error}</p>
                {onRetry && (
                    <button
                        type="button"
                        onClick={onRetry}
                        className="mt-3 rounded-lg bg-[#B91C1C] px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-800"
                    >
                        Coba lagi
                    </button>
                )}
            </div>
        );
    }

    if (slots.length === 0) {
        return (
            <div className="rounded-xl border border-dashed border-[#E2E8F0] bg-slate-50 p-6 text-center">
                <p className="text-sm font-semibold text-[#0F172A]">
                    Tidak ada jam operasional pada tanggal ini
                </p>
                <p className="mt-1 text-xs text-[#475569]">
                    Fasilitas tutup pada hari yang dipilih. Silakan pilih
                    tanggal lain.
                </p>
            </div>
        );
    }

    const availableCount = slots.filter((slot) => slot.available).length;

    return (
        <div>
            <div className="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs text-[#475569]">
                <div className="flex flex-wrap items-center gap-3">
                    <span className="inline-flex items-center gap-1.5">
                        <span className="h-2.5 w-2.5 rounded-full bg-[#1D4ED8]" />
                        Dipilih
                    </span>
                    <span className="inline-flex items-center gap-1.5">
                        <span className="h-2.5 w-2.5 rounded-full border border-emerald-500 bg-emerald-100" />
                        Tersedia ({availableCount})
                    </span>
                    <span className="inline-flex items-center gap-1.5">
                        <span className="h-2.5 w-2.5 rounded-full bg-slate-300" />
                        Tidak tersedia
                    </span>
                </div>
                {loading && (
                    <span className="font-medium text-[#1D4ED8]">
                        Menyegarkan…
                    </span>
                )}
            </div>

            <div
                role="listbox"
                aria-label="Pilihan slot waktu ruangan"
                className="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-4"
            >
                {slots.map((slot) => {
                    const isSelected =
                        selectedStart === slot.local_start &&
                        selectedEnd === slot.local_end;

                    return (
                        <button
                            key={`${slot.local_start}-${slot.local_end}`}
                            type="button"
                            role="option"
                            aria-selected={isSelected}
                            disabled={!slot.available}
                            onClick={() => slot.available && onSelectSlot(slot)}
                            title={slot.reason ?? 'Tersedia'}
                            className={`flex flex-col items-start rounded-xl border px-3 py-2.5 text-left transition focus:outline-none focus:ring-2 focus:ring-[#1D4ED8] focus:ring-offset-2 ${
                                isSelected
                                    ? 'border-[#1D4ED8] bg-[#1D4ED8] text-white shadow-sm'
                                    : slot.available
                                      ? 'border-[#E2E8F0] bg-white text-[#0F172A] hover:border-[#1D4ED8] hover:bg-blue-50/50'
                                      : 'cursor-not-allowed border-[#E2E8F0] bg-slate-100 text-slate-400'
                            }`}
                        >
                            <span className="text-sm font-bold">
                                {slot.local_start}–{slot.local_end}
                            </span>
                            <span
                                className={`mt-0.5 line-clamp-1 text-[11px] ${
                                    isSelected
                                        ? 'text-blue-100'
                                        : slot.available
                                          ? 'text-[#15803D]'
                                          : 'text-slate-500'
                                }`}
                            >
                                {slot.available
                                    ? 'Tersedia · WIB'
                                    : (slot.reason ?? 'Tidak tersedia')}
                            </span>
                        </button>
                    );
                })}
            </div>
        </div>
    );
}
