import { memo, useRef } from 'react';

function shortUnavailableLabel(reason) {
    if (!reason) {
        return 'Penuh';
    }
    const lower = reason.toLowerCase();
    if (lower.includes('lewat')) {
        return 'Sudah lewat';
    }
    if (lower.includes('kapasitas') || lower.includes('kursi')) {
        return 'Kapasitas kurang';
    }
    if (lower.includes('durasi')) {
        return 'Durasi penuh';
    }
    if (lower.includes('berurutan')) {
        return 'Tidak berurutan';
    }
    return 'Penuh';
}

export default memo(function SlotPicker({
    slots = [],
    loading = false,
    error = null,
    selectedSlotId = null,
    onSelectSlot,
    onRetry,
}) {
    const scrollRef = useRef(null);

    const scrollByAmount = (direction) => {
        if (!scrollRef.current) {
            return;
        }
        scrollRef.current.scrollBy({
            left: direction * 240,
            behavior: 'smooth',
        });
    };

    if (loading && slots.length === 0) {
        return (
            <div
                aria-busy="true"
                aria-label="Memuat slot kantin"
                className="flex items-center gap-3 overflow-hidden"
            >
                <div className="hidden h-9 w-9 shrink-0 animate-pulse rounded-full bg-slate-200 sm:block" />
                <div className="flex flex-1 gap-3 overflow-hidden">
                    {Array.from({ length: 5 }).map((_, index) => (
                        <div
                            key={index}
                            className="h-[58px] min-w-[164px] flex-1 animate-pulse rounded-full border border-[#E2E8F0] bg-slate-100"
                        />
                    ))}
                </div>
                <div className="hidden h-9 w-9 shrink-0 animate-pulse rounded-full bg-slate-200 sm:block" />
            </div>
        );
    }

    if (error) {
        return (
            <div
                role="alert"
                className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm text-[#B91C1C]"
            >
                <div>
                    <p className="font-semibold">Gagal memuat slot kantin</p>
                    <p className="mt-0.5 text-xs">{error}</p>
                </div>
                {onRetry && (
                    <button
                        type="button"
                        onClick={onRetry}
                        className="rounded-lg bg-[#B91C1C] px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-red-800"
                    >
                        Coba lagi
                    </button>
                )}
            </div>
        );
    }

    if (slots.length === 0) {
        return (
            <div className="rounded-2xl border border-dashed border-[#CBD5E1] bg-white px-6 py-5 text-center">
                <p className="text-sm font-semibold text-[#0F172A]">
                    Belum ada slot waktu aktif
                </p>
                <p className="mt-1 text-xs text-[#64748B]">
                    Kantin ini belum memiliki slot waktu yang dapat dipesan.
                    Silakan pilih kantin atau tanggal lain.
                </p>
            </div>
        );
    }

    return (
        <div className="relative flex items-center gap-2 sm:gap-3">
            <button
                type="button"
                onClick={() => scrollByAmount(-1)}
                aria-label="Geser slot ke kiri"
                className="hidden h-9 w-9 shrink-0 items-center justify-center rounded-full border border-[#E2E8F0] bg-white text-[#475569] shadow-sm transition hover:border-[#CBD5E1] hover:bg-slate-50 hover:text-[#0F172A] sm:inline-flex"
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
                    <path d="M15 18l-6-6 6-6" />
                </svg>
            </button>

            <div
                ref={scrollRef}
                role="listbox"
                aria-label="Pilihan slot waktu kantin"
                className="flex flex-1 snap-x snap-mandatory items-center gap-2.5 overflow-x-auto py-1 [scrollbar-width:none] sm:gap-3 [&::-webkit-scrollbar]:hidden"
            >
                {slots.map((slot) => {
                    const isSelected =
                        Number(selectedSlotId) === Number(slot.time_slot_id);
                    const isAvailable = Boolean(slot.available);

                    return (
                        <button
                            key={slot.time_slot_id}
                            type="button"
                            role="option"
                            aria-selected={isSelected}
                            disabled={!isAvailable}
                            onClick={() => isAvailable && onSelectSlot(slot)}
                            title={
                                slot.reason ??
                                `${slot.remaining_tables} dari ${slot.total_tables} meja tersedia`
                            }
                            className={`group flex min-w-[162px] flex-1 shrink-0 snap-start items-center justify-center gap-2.5 rounded-full border px-4 py-2.5 transition duration-150 focus:outline-none focus:ring-2 focus:ring-[#0F766E] focus:ring-offset-2 sm:min-w-[172px] sm:px-5 ${
                                isSelected
                                    ? 'border-[#0F766E] bg-[#0F766E] text-white shadow-md shadow-teal-900/15'
                                    : isAvailable
                                      ? 'border-[#E2E8F0] bg-white text-[#0F172A] shadow-[0_1px_2px_rgba(15,23,42,0.04)] hover:border-[#0F766E] hover:bg-teal-50/40'
                                      : 'cursor-not-allowed border-[#E2E8F0] bg-[#E2E8F0]/75 text-[#64748B]'
                            }`}
                        >
                            {isSelected && (
                                <span
                                    aria-hidden="true"
                                    className="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white text-[#0F766E]"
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
                                        <path d="M20 6L9 17l-5-5" />
                                    </svg>
                                </span>
                            )}

                            {!isAvailable && (
                                <span
                                    aria-hidden="true"
                                    className="inline-flex h-5 w-5 shrink-0 items-center justify-center text-[#64748B]"
                                >
                                    <svg
                                        className="h-4 w-4"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    >
                                        <rect
                                            x="5"
                                            y="11"
                                            width="14"
                                            height="10"
                                            rx="2"
                                        />
                                        <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                                    </svg>
                                </span>
                            )}

                            <span
                                className={`flex flex-col ${
                                    isSelected || !isAvailable
                                        ? 'text-left'
                                        : 'text-center'
                                }`}
                            >
                                <span
                                    className={`text-sm font-bold leading-tight tracking-tight ${
                                        isSelected
                                            ? 'text-white'
                                            : isAvailable
                                              ? 'text-[#0F172A]'
                                              : 'text-[#475569]'
                                    }`}
                                >
                                    {slot.local_start}–{slot.local_end}
                                </span>
                                <span
                                    className={`mt-0.5 text-[11px] font-medium leading-tight ${
                                        isSelected
                                            ? 'text-teal-100'
                                            : isAvailable
                                              ? 'text-[#64748B]'
                                              : 'text-[#64748B]'
                                    }`}
                                >
                                    {isAvailable
                                        ? `${slot.remaining_tables} meja tersedia`
                                        : shortUnavailableLabel(slot.reason)}
                                </span>
                            </span>
                        </button>
                    );
                })}
            </div>

            <button
                type="button"
                onClick={() => scrollByAmount(1)}
                aria-label="Geser slot ke kanan"
                className="hidden h-9 w-9 shrink-0 items-center justify-center rounded-full border border-[#E2E8F0] bg-white text-[#475569] shadow-sm transition hover:border-[#CBD5E1] hover:bg-slate-50 hover:text-[#0F172A] sm:inline-flex"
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
                    <path d="M9 18l6-6-6-6" />
                </svg>
            </button>
        </div>
    );
});
