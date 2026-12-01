export default function SlotPicker({
    slots = [],
    loading = false,
    error = null,
    selectedSlotId = null,
    onSelectSlot,
    onRetry,
}) {
    if (loading && slots.length === 0) {
        return (
            <div
                aria-busy="true"
                aria-label="Memuat slot kantin"
                className="grid grid-cols-2 gap-2.5 sm:grid-cols-3"
            >
                {Array.from({ length: 6 }).map((_, index) => (
                    <div
                        key={index}
                        className="h-20 animate-pulse rounded-xl border border-[#E2E8F0] bg-slate-100"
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
                <p className="font-semibold">Gagal memuat slot kantin</p>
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
                    Belum ada slot waktu aktif
                </p>
                <p className="mt-1 text-xs text-[#475569]">
                    Kantin ini belum memiliki slot waktu yang dapat dipesan.
                    Silakan pilih kantin lain.
                </p>
            </div>
        );
    }

    return (
        <div
            role="listbox"
            aria-label="Pilihan slot waktu kantin"
            className="grid grid-cols-2 gap-2.5 sm:grid-cols-3"
        >
            {slots.map((slot) => {
                const isSelected =
                    Number(selectedSlotId) === Number(slot.time_slot_id);

                return (
                    <button
                        key={slot.time_slot_id}
                        type="button"
                        role="option"
                        aria-selected={isSelected}
                        disabled={!slot.available}
                        onClick={() => slot.available && onSelectSlot(slot)}
                        title={slot.reason ?? `${slot.remaining_tables} meja tersisa`}
                        className={`flex flex-col items-start rounded-xl border px-3.5 py-3 text-left transition focus:outline-none focus:ring-2 focus:ring-[#0F766E] focus:ring-offset-2 ${
                            isSelected
                                ? 'border-[#0F766E] bg-[#0F766E] text-white shadow-sm'
                                : slot.available
                                  ? 'border-[#E2E8F0] bg-white text-[#0F172A] hover:border-[#0F766E] hover:bg-teal-50/50'
                                  : 'cursor-not-allowed border-[#E2E8F0] bg-slate-100 text-slate-400'
                        }`}
                    >
                        <span className="text-sm font-bold">
                            {slot.local_start}–{slot.local_end} WIB
                        </span>
                        <span
                            className={`mt-0.5 text-xs ${
                                isSelected
                                    ? 'text-teal-100'
                                    : slot.available
                                      ? 'font-semibold text-[#0F766E]'
                                      : 'text-slate-500'
                            }`}
                        >
                            {slot.available
                                ? `Sisa ${slot.remaining_tables} dari ${slot.total_tables} meja`
                                : (slot.reason ?? 'Penuh')}
                        </span>
                    </button>
                );
            })}
        </div>
    );
}
