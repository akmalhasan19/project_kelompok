export default function TablePicker({
    tables = [],
    participants = 1,
    selectedTableId = null,
    onSelectTable,
}) {
    if (tables.length === 0) {
        return (
            <div className="rounded-xl border border-dashed border-[#E2E8F0] bg-slate-50 p-5 text-center">
                <p className="text-sm font-semibold text-[#0F172A]">
                    Pilih slot waktu terlebih dahulu
                </p>
                <p className="mt-1 text-xs text-[#475569]">
                    Daftar meja beserta status kapasitas akan muncul setelah
                    slot dipilih.
                </p>
            </div>
        );
    }

    return (
        <div
            role="listbox"
            aria-label="Pilihan meja kantin"
            className="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3"
        >
            {tables.map((table) => {
                const isSelected =
                    Number(selectedTableId) === Number(table.id);
                const disabled = !table.available || !table.sufficient_seats;

                return (
                    <button
                        key={table.id}
                        type="button"
                        role="option"
                        aria-selected={isSelected}
                        disabled={disabled}
                        onClick={() => !disabled && onSelectTable(table)}
                        title={
                            table.reason ??
                            `Meja ${table.code} (${table.seat_count} kursi)`
                        }
                        className={`flex flex-col items-start rounded-xl border p-3.5 text-left transition focus:outline-none focus:ring-2 focus:ring-[#0F766E] focus:ring-offset-2 ${
                            isSelected
                                ? 'border-[#0F766E] bg-[#0F766E] text-white shadow-sm'
                                : !disabled
                                  ? 'border-[#E2E8F0] bg-white text-[#0F172A] hover:border-[#0F766E] hover:bg-teal-50/50'
                                  : 'cursor-not-allowed border-[#E2E8F0] bg-slate-100 text-slate-400'
                        }`}
                    >
                        <div className="flex w-full items-center justify-between gap-2">
                            <span className="text-sm font-bold">
                                Meja {table.code}
                            </span>
                            <span
                                className={`rounded-full px-2 py-0.5 text-[11px] font-semibold ${
                                    isSelected
                                        ? 'bg-teal-800 text-white'
                                        : table.sufficient_seats
                                          ? 'bg-slate-100 text-[#475569]'
                                          : 'bg-red-50 text-[#B91C1C]'
                                }`}
                            >
                                {table.seat_count} kursi
                            </span>
                        </div>
                        <p
                            className={`mt-1 text-xs ${
                                isSelected ? 'text-teal-100' : 'text-[#475569]'
                            }`}
                        >
                            {table.zone ? `Zona ${table.zone}` : 'Area utama'}
                        </p>
                        <p
                            className={`mt-1.5 text-[11px] font-medium ${
                                isSelected
                                    ? 'text-white'
                                    : !disabled
                                      ? 'text-[#15803D]'
                                      : 'text-[#B91C1C]'
                            }`}
                        >
                            {!disabled
                                ? `Tersedia untuk ${participants} orang`
                                : !table.sufficient_seats
                                  ? `Kursi kurang (butuh ${participants} kursi)`
                                  : (table.reason ?? 'Sudah dipesan')}
                        </p>
                    </button>
                );
            })}
        </div>
    );
}
